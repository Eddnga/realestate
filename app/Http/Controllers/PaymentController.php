<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Services\BillingService;
use App\Services\PaymentService;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Landlords: see all payments, record any kind, approve caretakers' cash.
 * Caretakers with "Can record cash": record cash for tenants on their properties.
 */
class PaymentController extends Controller
{
    public function __construct(private CurrentAccount $current, private PaymentService $payments) {}

    public function index(Request $request): View
    {
        abort_unless($this->current->is(Role::Landlord), 403);

        $period = (string) $request->input('period', BillingService::currentPeriod());
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $period = BillingService::currentPeriod();
        }
        [$y, $m] = explode('-', $period);

        $list = Payment::with('lease.unit', 'lease.tenant.user')
            ->where('status', '!=', 'pending_approval')
            ->whereYear('paid_at', $y)->whereMonth('paid_at', $m)
            ->latest('paid_at')->get();

        return view('payments.index', [
            'payments' => $list,
            'pending' => Payment::with('lease.unit', 'lease.tenant.user')->where('status', 'pending_approval')->latest('paid_at')->get(),
            'period' => $period,
            'total' => (int) $list->where('status', 'matched')->sum('amount_cents'),
            'byMethod' => $list->where('status', 'matched')->groupBy(fn ($p) => PaymentService::label($p->method))->map->sum('amount_cents'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeRecord();
        $ids = $request->user()->visiblePropertyIds($this->current->role());

        $leases = Lease::with('unit.property', 'tenant.user')
            ->whereIn('status', ['active', 'notice'])
            ->when($ids !== null, fn ($q) => $q->whereHas('unit', fn ($u) => $u->whereIn('property_id', $ids)))
            ->get()->sortBy(fn ($l) => $l->unit->code)->values();

        $balances = \App\Models\Invoice::whereIn('lease_id', $leases->pluck('id'))->whereIn('status', ['open', 'partial'])
            ->groupBy('lease_id')->selectRaw('lease_id, SUM(balance_cents) as bal')->pluck('bal', 'lease_id');

        return view('payments.create', [
            'leases' => $leases,
            'balances' => $balances,
            'selected' => $request->integer('lease') ?: null,
            'isLandlord' => $this->current->is(Role::Landlord),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRecord();
        $isLandlord = $this->current->is(Role::Landlord);

        $data = $request->validate([
            'lease_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', Rule::in($isLandlord ? array_keys(PaymentService::METHODS) : ['cash'])],
            'reference' => [Rule::requiredIf($request->input('method') === 'mpesa'), 'nullable', 'string', 'max:40',
                $request->input('method') === 'mpesa' ? Rule::unique('payments', 'mpesa_code') : 'nullable'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'reference.required' => 'Type the M-Pesa code from the message, e.g. QLA3K9X1TZ.',
            'reference.unique' => 'This M-Pesa code has already been recorded.',
        ]);

        $lease = Lease::with('unit', 'tenant.user')->whereIn('status', ['active', 'notice'])->findOrFail($data['lease_id']);
        $ids = $request->user()->visiblePropertyIds($this->current->role());
        abort_if($ids !== null && ! in_array($lease->unit->property_id, $ids, true), 403);

        $proof = $request->file('proof')?->store('payment-proofs/'.$this->current->id(), 'local');

        $payment = $this->payments->record(
            $lease, Money::toCents($data['amount']), $data['method'], $data['paid_at'],
            $data['reference'] ?? null, $data['note'] ?? null, $request->user(),
            needsApproval: ! $isLandlord, proofPath: $proof,
        );

        $who = $lease->tenant->user->name;

        return redirect()->route($isLandlord ? 'payments.index' : 'payments.create')
            ->with('status', $isLandlord
                ? Money::format($payment->amount_cents)." from {$who} recorded and receipt sent."
                : Money::format($payment->amount_cents)." from {$who} sent to the landlord for approval.");
    }

    public function approve(int $payment): RedirectResponse
    {
        abort_unless($this->current->is(Role::Landlord), 403);
        $payment = Payment::where('status', 'pending_approval')->findOrFail($payment);
        $this->payments->approve($payment);

        return back()->with('status', 'Payment approved and receipt sent.');
    }

    public function reject(Request $request, int $payment): RedirectResponse
    {
        abort_unless($this->current->is(Role::Landlord), 403);
        $payment = Payment::where('status', 'pending_approval')->findOrFail($payment);
        $this->payments->reject($payment, $request->input('reason'));

        return back()->with('status', 'Payment rejected.');
    }

    private function authorizeRecord(): void
    {
        $membership = view()->shared('currentMembership');

        abort_unless(
            $this->current->is(Role::Landlord) || ($this->current->is(Role::Caretaker) && $membership?->can('record_cash')),
            403, 'Your landlord hasn\'t allowed you to record cash.',
        );
    }
}
