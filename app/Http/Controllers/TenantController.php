<?php

namespace App\Http\Controllers;

use App\Contracts\SmsSender;
use App\Actions\Leasing\MoveInTenant;
use App\Actions\Leasing\MoveOutTenant;
use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\CurrentAccount;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tenants and leases. Landlords see everything; caretakers see the tenants on their properties
 * and can move tenants in only when the landlord has switched on "Can add tenants".
 */
class TenantController extends Controller
{
    public function __construct(private CurrentAccount $current) {}

    public function index(Request $request): View
    {
        $propertyIds = $this->propertyIds($request);
        $status = $request->query('status', 'current');
        $search = trim((string) $request->query('q'));
        $propertyFilter = $request->integer('property') ?: null;

        $leases = Lease::query()
            ->with(['unit.property', 'tenant.user'])
            ->whereHas('unit', function ($q) use ($propertyIds, $propertyFilter) {
                if ($propertyIds !== null) {
                    $q->whereIn('property_id', $propertyIds);
                }
                if ($propertyFilter) {
                    $q->where('property_id', $propertyFilter);
                }
            })
            ->when($status === 'current', fn ($q) => $q->whereIn('status', ['active', 'notice']))
            ->when($status === 'past', fn ($q) => $q->where('status', 'ended'))
            ->when($search !== '', function ($q) use ($search) {
                $phone = Phone::normalize($search);
                $q->where(function ($w) use ($search, $phone) {
                    $w->whereHas('tenant.user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->when($phone, fn ($u) => $u->orWhere('phone', $phone)))
                      ->orWhereHas('unit', fn ($u) => $u->where('code', 'like', '%'.strtoupper($search).'%'));
                });
            })
            ->orderByDesc('start_date')
            ->paginate(25)->withQueryString();

        $balances = Invoice::whereIn('lease_id', $leases->pluck('id'))->whereNotIn('status', ['void', 'draft'])
            ->groupBy('lease_id')->selectRaw('lease_id, SUM(balance_cents) as bal')->pluck('bal', 'lease_id');

        return view('tenants.index', [
            'leases' => $leases,
            'balances' => $balances,
            'properties' => Property::visible($propertyIds)->orderBy('name')->get(['id', 'name']),
            'status' => $status,
            'search' => $search,
            'propertyFilter' => $propertyFilter,
            'canAdd' => $this->canAdd(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeAdd();

        $vacant = Unit::with('property')
            ->whereIn('status', ['vacant', 'reserved'])
            ->when($this->propertyIds($request) !== null, fn ($q) => $q->whereIn('property_id', $this->propertyIds($request)))
            ->orderBy('code')->get();

        return view('tenants.create', [
            'vacant' => $vacant,
            'selected' => $request->integer('unit') ?: null,
        ]);
    }

    public function store(Request $request, MoveInTenant $moveIn): RedirectResponse
    {
        $this->authorizeAdd();

        $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);
        $kin = Phone::normalize($request->input('next_of_kin_phone'));
        if ($kin) {
            $request->merge(['next_of_kin_phone' => $kin]);
        }

        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^254[17]\d{8}$/'],
            'id_number' => ['nullable', 'string', 'max:30'],
            'next_of_kin_name' => ['nullable', 'string', 'max:120'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'rent' => ['required', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'billing_day' => ['required', 'integer', 'between:1,28'],
            'opening_reading' => ['nullable', 'integer', 'min:0'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'phone.regex' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.',
            'billing_day.between' => 'Pick a day from 1 to 28 so it exists in every month.',
        ]);

        $unit = Unit::with('property')->findOrFail($data['unit_id']);
        $ids = $this->propertyIds($request);
        abort_if($ids !== null && ! in_array($unit->property_id, $ids, true), 403);

        try {
            $lease = $moveIn->handle($unit, [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'id_number' => $data['id_number'] ?? null,
                'next_of_kin_name' => $data['next_of_kin_name'] ?? null,
                'next_of_kin_phone' => $data['next_of_kin_phone'] ?? null,
                'start_date' => $data['start_date'],
                'rent_cents' => Money::toCents($data['rent']),
                'deposit_cents' => Money::toCents($data['deposit'] ?? 0),
                'billing_day' => (int) $data['billing_day'],
                'opening_reading' => $data['opening_reading'] ?? null,
            ], $request->file('documents', []), $request->boolean('send_sms', true), $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['unit_id' => $e->getMessage()]);
        }

        return redirect()->route('tenants.show', $lease->tenant_id)
            ->with('status', "{$data['name']} moved into {$unit->code}.".($request->boolean('send_sms', true) ? ' Welcome SMS sent.' : ''));
    }

    public function show(Request $request, int $tenant): View
    {
        $tenant = Tenant::with(['user', 'leases' => fn ($q) => $q->with('unit.property')->orderByDesc('start_date')])->findOrFail($tenant);
        $this->authorizeView($request, $tenant);

        $leaseIds = $tenant->leases->pluck('id');

        return view('tenants.show', [
            'tenant' => $tenant,
            'current' => $tenant->leases->first(fn ($l) => in_array($l->status, ['active', 'notice'])),
            'invoices' => Invoice::whereIn('lease_id', $leaseIds)->with('lease.unit')->orderByDesc('period')->limit(12)->get(),
            'payments' => Payment::whereIn('lease_id', $leaseIds)->latest('paid_at')->limit(12)->get(),
            'balance' => (int) Invoice::whereIn('lease_id', $leaseIds)->whereNotIn('status', ['void', 'draft'])->sum('balance_cents'),
            'isLandlord' => $this->current->is(Role::Landlord),
            'canMoveOut' => $this->canMoveOut(),
        ]);
    }

    public function moveOut(Request $request, int $lease, MoveOutTenant $moveOut, SmsSender $sms): RedirectResponse
    {
        abort_unless($this->canMoveOut(), 403, 'Your landlord hasn\'t allowed caretakers to move tenants out.');
        $isLandlord = $this->current->is(Role::Landlord);
        $ids = $this->propertyIds($request);

        $lease = Lease::with('unit', 'tenant.user')->whereIn('status', ['active', 'notice'])
            ->when($ids !== null, fn ($q) => $q->whereHas('unit', fn ($u) => $u->whereIn('property_id', $ids)))
            ->findOrFail($lease);

        // The deposit is the landlord's decision: a caretaker's move-out leaves it for the landlord to settle
        if (! $isLandlord) {
            $request->request->remove('deposit_refund');
        }

        $data = $request->validate([
            'end_date' => ['required', 'date', 'after_or_equal:'.$lease->start_date->toDateString()],
            'closing_reading' => ['nullable', 'integer', 'min:'.($lease->opening_reading ?? 0)],
            'deposit_refund' => ['nullable', 'numeric', 'min:0', 'max:'.($lease->deposit_cents / 100)],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'deposit_refund.max' => 'The refund can\'t be more than the deposit ('.Money::format($lease->deposit_cents).').',
            'closing_reading.min' => 'The final reading can\'t be lower than the move-in reading.',
        ]);

        $moveOut->handle(
            $lease,
            $data['end_date'],
            $data['closing_reading'] ?? null,
            isset($data['deposit_refund']) ? Money::toCents($data['deposit_refund']) : null,
            $data['note'] ?? null,
        );

        if (! $isLandlord) {
            $by = $request->user()->name;
            $reading = isset($data['closing_reading']) ? " Final water reading: {$data['closing_reading']}." : '';
            $landlords = Membership::where('account_id', $this->current->id())->where('role', Role::Landlord->value)->with('user:id,phone')->get();
            foreach ($landlords as $m) {
                if ($m->user?->phone) {
                    $sms->send($m->user->phone, "RentDesk: {$by} moved {$lease->tenant->user->name} out of {$lease->unit->code} on "
                        .\Carbon\Carbon::parse($data['end_date'])->format('j M').".{$reading} Settle the deposit in RentDesk.", $this->current->id(), 'move_out');
                }
            }
        }

        return redirect()->route('tenants.show', $lease->tenant_id)
            ->with('status', "{$lease->tenant->user->name} moved out of {$lease->unit->code}. The unit is vacant and its QR link was reset."
                .($isLandlord ? '' : ' The landlord has been told and will settle the deposit.'));
    }

    /** Landlord records the deposit refund after a move-out (e.g. one a caretaker did). */
    public function deposit(Request $request, int $lease): RedirectResponse
    {
        abort_unless($this->current->is(Role::Landlord), 403);
        $lease = Lease::with('tenant.user', 'unit')->where('status', 'ended')->findOrFail($lease);
        $data = $request->validate([
            'deposit_refund' => ['required', 'numeric', 'min:0', 'max:'.($lease->deposit_cents / 100)],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['deposit_refund.max' => 'The refund can\'t be more than the deposit ('.Money::format($lease->deposit_cents).').']);

        $lease->update([
            'deposit_refund_cents' => Money::toCents($data['deposit_refund']),
            'move_out_note' => trim(($lease->move_out_note ? $lease->move_out_note.' · ' : '').($data['note'] ?? '')) ?: $lease->move_out_note,
        ]);

        return back()->with('status', 'Deposit refund of '.Money::format($lease->deposit_refund_cents)." recorded for {$lease->tenant->user->name}.");
    }

    private function canMoveOut(): bool
    {
        $membership = view()->shared('currentMembership');

        return $this->current->is(Role::Landlord)
            || ($this->current->is(Role::Caretaker) && $membership?->can('move_out'));
    }

    public function document(Request $request, int $tenant, int $index): StreamedResponse
    {
        $tenant = Tenant::findOrFail($tenant);
        $this->authorizeView($request, $tenant);
        $doc = $tenant->documents[$index] ?? abort(404);

        return Storage::disk('local')->download($doc['path'], $doc['name']);
    }

    /** null = all properties (landlord); otherwise the caretaker's assigned properties. */
    private function propertyIds(Request $request): ?array
    {
        return $request->user()->visiblePropertyIds($this->current->role());
    }

    private function canAdd(): bool
    {
        $membership = view()->shared('currentMembership');

        return $this->current->is(Role::Landlord)
            || ($this->current->is(Role::Caretaker) && $membership?->can('add_tenants'));
    }

    private function authorizeAdd(): void
    {
        abort_unless($this->canAdd(), 403, 'Your landlord hasn\'t allowed caretakers to add tenants.');
    }

    private function authorizeView(Request $request, Tenant $tenant): void
    {
        $ids = $this->propertyIds($request);

        if ($ids !== null) {
            $onMine = $tenant->leases()->whereHas('unit', fn ($q) => $q->whereIn('property_id', $ids))->exists();
            abort_unless($onMine, 403);
        }
    }
}
