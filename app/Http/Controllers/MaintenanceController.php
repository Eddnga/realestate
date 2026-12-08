<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceUpdate;
use App\Models\Membership;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Services\MaintenanceService;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Repairs for all three roles:
 *  - tenants report and follow their own house's requests, confirm or reopen;
 *  - caretakers work the requests on their properties;
 *  - landlords see everything, approve costs, assign caretakers.
 */
class MaintenanceController extends Controller
{
    public function __construct(private CurrentAccount $current, private MaintenanceService $service) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'active');
        $propertyFilter = $request->integer('property') ?: null;

        $base = $this->visible($request)
            ->when($propertyFilter, fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('property_id', $propertyFilter)));

        $counts = [
            'active' => (clone $base)->whereIn('status', ['open', 'assigned', 'in_progress'])->count(),
            'approval' => (clone $base)->where('status', 'awaiting_approval')->count(),
            'resolved' => (clone $base)->where('status', 'resolved')->count(),
            'done' => (clone $base)->whereIn('status', ['closed', 'cancelled'])->count(),
        ];

        $requests = (clone $base)->with('unit.property', 'raiser', 'assignee')
            ->when($tab === 'active', fn ($q) => $q->whereIn('status', ['open', 'assigned', 'in_progress']))
            ->when($tab === 'approval', fn ($q) => $q->where('status', 'awaiting_approval'))
            ->when($tab === 'resolved', fn ($q) => $q->where('status', 'resolved'))
            ->when($tab === 'done', fn ($q) => $q->whereIn('status', ['closed', 'cancelled']))
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->latest()->paginate(20)->withQueryString();

        $ids = $request->user()->visiblePropertyIds($this->current->role());

        return view('maintenance.index', [
            'requests' => $requests,
            'counts' => $counts,
            'tab' => $tab,
            'role' => $this->current->role(),
            'properties' => $this->current->is(Role::Tenant) ? collect() : Property::visible($ids)->orderBy('name')->get(['id', 'name']),
            'propertyFilter' => $propertyFilter,
            'spentThisMonth' => (int) (clone $base)->whereIn('status', ['resolved', 'closed'])
                ->where('resolved_at', '>=', now()->startOfMonth())->sum('cost_cents'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('maintenance.create', [
            'units' => $this->reportableUnits($request),
            'selected' => $request->integer('unit') ?: null,
            'categories' => MaintenanceService::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(array_keys(MaintenanceService::CATEGORIES))],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:6144'],
        ], ['title.required' => 'Say in a few words what\'s wrong.']);

        $unit = $this->reportableUnits($request)->firstWhere('id', (int) $data['unit_id']) ?? abort(403);
        $repair = $this->service->create($unit, $request->user(), $data, $request->file('photos', []));

        return redirect()->route('maintenance.show', $repair->id)
            ->with('status', $repair->assigned_to ? 'Request sent. The caretaker has been notified by SMS.' : 'Request sent to the landlord.');
    }

    public function show(Request $request, int $repair): View
    {
        $repair = $this->find($request, $repair);
        $repair->load(['unit.property.caretakers', 'raiser', 'assignee', 'updates' => fn ($q) => $q->with('user')->oldest()]);

        $caretakers = $this->current->is(Role::Landlord)
            ? User::whereIn('id', Membership::where('account_id', $this->current->id())->where('role', Role::Caretaker->value)->pluck('user_id'))->orderBy('name')->get()
            : collect();

        return view('maintenance.show', [
            'repair' => $repair,
            'role' => $this->current->role(),
            'caretakers' => $caretakers,
            'limit' => $this->current->account()->repair_approval_limit_cents,
        ]);
    }

    /** One endpoint for every step; the service checks the step fits the current status. */
    public function act(Request $request, int $repair, string $action): RedirectResponse
    {
        $repair = $this->find($request, $repair);
        $role = $this->current->role();
        $user = $request->user();
        $staff = in_array($role, [Role::Landlord, Role::Caretaker], true);

        try {
            switch ($action) {
                case 'start':
                    abort_unless($staff, 403);
                    $this->service->start($repair, $user);
                    $msg = 'Marked as in progress. The tenant was told.';
                    break;

                case 'note':
                    $data = $request->validate(['note' => ['required', 'string', 'max:1000'], 'photos.*' => ['image', 'max:6144']]);
                    $this->service->note($repair, $user, $data['note'], $request->file('photos', []));
                    $msg = 'Update added.';
                    break;

                case 'resolve':
                    abort_unless($staff, 403);
                    $data = $request->validate([
                        'cost' => ['nullable', 'numeric', 'min:0'],
                        'charge_to' => ['required', Rule::in(['landlord', 'tenant'])],
                        'note' => ['nullable', 'string', 'max:1000'],
                        'photos.*' => ['image', 'max:6144'],
                    ]);
                    $cost = Money::toCents($data['cost'] ?? 0);
                    $this->service->resolve($repair, $user, $role, $cost, $data['charge_to'], $data['note'] ?? null, $request->file('photos', []));
                    $msg = $repair->fresh()->status === 'awaiting_approval'
                        ? 'Sent to the landlord to approve the cost of '.Money::format($cost).'.'
                        : 'Marked fixed. The tenant was asked to confirm.';
                    break;

                case 'approve':
                    abort_unless($role === Role::Landlord, 403);
                    $this->service->approve($repair, $user);
                    $msg = 'Cost approved. The tenant was asked to confirm the fix.';
                    break;

                case 'reject':
                    abort_unless($role === Role::Landlord, 403);
                    $this->service->reject($repair, $user, $request->input('reason'));
                    $msg = 'Cost not approved. The caretaker was told.';
                    break;

                case 'assign':
                    abort_unless($role === Role::Landlord, 403);
                    $caretakerIds = Membership::where('account_id', $this->current->id())->where('role', Role::Caretaker->value)->pluck('user_id');
                    $caretaker = User::whereIn('id', $caretakerIds)->findOrFail($request->integer('caretaker_id'));
                    $this->service->assign($repair, $caretaker, $user);
                    $msg = "Assigned to {$caretaker->name}.";
                    break;

                case 'confirm':
                    abort_unless(in_array($role, [Role::Tenant, Role::Landlord], true), 403);
                    $this->service->confirm($repair, $user, $role === Role::Tenant ? 'Tenant confirmed it\'s fixed' : 'Closed by landlord');
                    $msg = 'Closed. Thank you!';
                    break;

                case 'reopen':
                    abort_unless(in_array($role, [Role::Tenant, Role::Landlord], true), 403);
                    $this->service->reopen($repair, $user, $request->input('reason'));
                    $msg = 'Reopened. The caretaker was told.';
                    break;

                case 'cancel':
                    abort_unless($role === Role::Landlord || $repair->raised_by === $user->id, 403);
                    $this->service->cancel($repair, $user);
                    $msg = 'Request cancelled.';
                    break;

                default:
                    abort(404);
            }
        } catch (LogicException $e) {
            return back()->withErrors(['repair' => $e->getMessage()]);
        }

        return redirect()->route('maintenance.show', $repair->id)->with('status', $msg);
    }

    public function photo(Request $request, int $repair, int $update, int $index): StreamedResponse
    {
        $repair = $this->find($request, $repair);
        $u = MaintenanceUpdate::where('maintenance_request_id', $repair->id)->findOrFail($update);
        $path = $u->photos[$index] ?? abort(404);

        return Storage::disk('local')->response($path);
    }

    /** Requests this person may see. */
    private function visible(Request $request): Builder
    {
        $query = MaintenanceRequest::query();

        return match ($this->current->role()) {
            Role::Landlord => $query,
            Role::Caretaker => $query->whereHas('unit', fn ($u) => $u->whereIn('property_id', $request->user()->visiblePropertyIds(Role::Caretaker))),
            Role::Tenant => $query->where(fn ($q) => $q->whereIn('unit_id', $this->tenantUnitIds($request))->orWhere('raised_by', $request->user()->id)),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function find(Request $request, int $id): MaintenanceRequest
    {
        return $this->visible($request)->findOrFail($id);
    }

    private function tenantUnitIds(Request $request): array
    {
        return Lease::whereIn('status', ['active', 'notice'])
            ->whereHas('tenant', fn ($t) => $t->where('user_id', $request->user()->id))
            ->pluck('unit_id')->all();
    }

    /** Units this person can report a problem for. */
    private function reportableUnits(Request $request)
    {
        $role = $this->current->role();

        return Unit::with('property')
            ->when($role === Role::Tenant, fn ($q) => $q->whereIn('id', $this->tenantUnitIds($request)))
            ->when($role === Role::Caretaker, fn ($q) => $q->whereIn('property_id', $request->user()->visiblePropertyIds(Role::Caretaker)))
            ->orderBy('code')->get();
    }
}
