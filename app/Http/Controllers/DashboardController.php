<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function landlord(Request $request, CurrentAccount $current): View
    {
        $period = now()->format('Y-m');
        $invoices = fn () => Invoice::where('invoices.period', $period)->whereNotIn('invoices.status', ['void', 'draft']);

        $expected = (int) $invoices()->sum('total_cents');
        $outstanding = (int) $invoices()->sum('balance_cents');
        $collected = $expected - $outstanding;
        $pct = $expected ? (int) round($collected / $expected * 100) : 0;
        $owingCount = $invoices()->where('balance_cents', '>', 0)->count();

        $unitCount = Unit::count();
        $occupied = Unit::where('status', 'occupied')->count();
        $openRepairs = MaintenanceRequest::where('status', '!=', 'closed')->count();
        $awaitingApproval = MaintenanceRequest::where('status', 'awaiting_approval')->count();
        $unmatched = Payment::where('status', 'unmatched')->count();
        $pendingCash = Payment::where('status', 'pending_approval')->count();
        $drafts = Invoice::where('period', $period)->where('status', 'draft')->count();
        $flagged = \App\Models\MeterReading::where('status', 'flagged')->count();
        $missingReadings = Unit::where('status', 'occupied')
            ->whereDoesntHave('meterReadings', fn ($q) => $q->where('period', $period))->count();

        // Per-property collection for this month
        $sums = $invoices()
            ->join('leases', 'leases.id', '=', 'invoices.lease_id')
            ->join('units', 'units.id', '=', 'leases.unit_id')
            ->groupBy('units.property_id')
            ->selectRaw('units.property_id as pid, SUM(invoices.total_cents) as expected, SUM(invoices.balance_cents) as outstanding')
            ->get()->keyBy('pid');

        $properties = Property::withCount([
            'units',
            'units as occupied_count' => fn ($q) => $q->where('status', 'occupied'),
        ])->orderBy('name')->get()->map(function (Property $p) use ($sums) {
            $e = (int) ($sums[$p->id]->expected ?? 0);
            $o = (int) ($sums[$p->id]->outstanding ?? 0);

            return [
                'name' => $p->name, 'location' => $p->location,
                'units' => $p->units_count, 'occupied' => $p->occupied_count,
                'expected' => $e, 'collected' => $e - $o, 'outstanding' => $o,
                'pct' => $e ? (int) round(($e - $o) / $e * 100) : 0,
            ];
        });

        // "Needs your attention": [label, url, tone]
        $attention = collect([
            $unmatched ? ["{$unmatched} M-Pesa ".str('payment')->plural($unmatched).' could not be matched to a house', route('payments.index'), 'red'] : null,
            $pendingCash ? ["{$pendingCash} cash ".str('payment')->plural($pendingCash).' waiting for your approval', route('payments.index'), 'amber'] : null,
            $awaitingApproval ? ["{$awaitingApproval} repair ".str('cost')->plural($awaitingApproval).' above your limit to approve', route('soon', 'maintenance'), 'amber'] : null,
            $flagged ? ["{$flagged} unusually high water ".str('reading')->plural($flagged).' to check', route('water.index'), 'amber'] : null,
            $drafts ? ["{$drafts} ".str('invoice')->plural($drafts).' waiting for a water reading before sending', route('invoices.index', ['status' => 'draft']), 'blue'] : null,
            $missingReadings ? ["{$missingReadings} ".str('house')->plural($missingReadings).' still need a water reading this month', route('water.index'), 'blue'] : null,
            $owingCount ? ["{$owingCount} ".str('tenant')->plural($owingCount).' still owe '.Money::format($outstanding), route('payments.index'), 'zinc'] : null,
        ])->filter()->values();

        $owing = $invoices()->where('balance_cents', '>', 0)
            ->with('lease.unit', 'lease.tenant.user')
            ->orderByDesc('balance_cents')->limit(8)->get();

        $recentPayments = Payment::where('status', 'matched')
            ->with('lease.unit', 'lease.tenant.user')
            ->latest('paid_at')->limit(6)->get();

        $cards = [
            ['Collected this month', Money::format($collected), "{$pct}% of ".Money::format($expected), 'banknotes', $pct],
            ['Outstanding', Money::format($outstanding), "{$owingCount} ".str('tenant')->plural($owingCount).' owing', 'exclamation-circle', null],
            ['Occupancy', "{$occupied} / {$unitCount}", ($unitCount - $occupied).' vacant', 'key', $unitCount ? (int) round($occupied / $unitCount * 100) : 0],
            ['Open repairs', (string) $openRepairs, "{$awaitingApproval} need approval", 'wrench-screwdriver', null],
        ];

        // Overdue / unpaid rent with how late it is (like "delayed work orders")
        $overdue = $owing->map(function (Invoice $inv) {
            $late = (int) $inv->due_date->startOfDay()->diffInDays(today(), false);
            [$label, $tone] = match (true) {
                $late >= 14 => ['Urgent', 'red'],
                $late >= 5 => ['High', 'orange'],
                $late > 0 => ['Normal', 'green'],
                default => ['Not due', 'zinc'],
            };

            return ['invoice' => $inv, 'late' => $late, 'label' => $label, 'tone' => $tone];
        });

        $newRequests = MaintenanceRequest::whereIn('status', ['open', 'assigned'])
            ->with('raiser', 'unit')->latest()->limit(3)->get();

        $vacantUnits = Unit::where('status', 'vacant')->with('property')->orderBy('code')->limit(3)->get();

        // Property spotlight (right-hand panel): pick with ?property=ID, default the first
        $propertyList = Property::withCount('units')->orderByDesc('units_count')->orderBy('name')->get(['id', 'name']);
        $spot = $propertyList->firstWhere('id', $request->integer('property')) ?? $propertyList->first();
        $spotlight = $spot ? $this->spotlight($spot->id, $period) : null;

        return view('dashboards.landlord', compact(
            'cards', 'attention', 'properties', 'owing', 'recentPayments', 'pct',
            'overdue', 'newRequests', 'vacantUnits', 'propertyList', 'spot', 'spotlight',
        ));
    }

    /** Numbers for one property: stats, occupancy, repairs by status, caretakers. */
    private function spotlight(int $propertyId, string $period): array
    {
        $property = Property::with('caretakers')->findOrFail($propertyId);
        $units = Unit::where('property_id', $propertyId);
        $total = (clone $units)->count();
        $occupied = (clone $units)->where('status', 'occupied')->count();
        $owing = Invoice::where('period', $period)->where('balance_cents', '>', 0)
            ->whereHas('lease.unit', fn ($q) => $q->where('property_id', $propertyId))->count();

        $repairs = MaintenanceRequest::whereHas('unit', fn ($q) => $q->where('property_id', $propertyId))
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'property' => $property,
            'stats' => [['Tenants', $occupied], ['Units', $total], ['Vacant', $total - $occupied], ['Owing', $owing]],
            'occupancy' => $total ? (int) round($occupied / $total * 100) : 0,
            // [label, count, svg colour]
            'repairs' => [
                ['New', (int) (($repairs['open'] ?? 0) + ($repairs['assigned'] ?? 0)), '#f59e0b'],
                ['In progress', (int) ($repairs['in_progress'] ?? 0), '#0ea5e9'],
                ['Needs approval', (int) ($repairs['awaiting_approval'] ?? 0), '#ef4444'],
                ['Done', (int) (($repairs['resolved'] ?? 0) + ($repairs['closed'] ?? 0)), '#16a34a'],
            ],
        ];
    }

    public function caretaker(Request $request): View
    {
        $propertyIds = $request->user()->visiblePropertyIds(Role::Caretaker);
        $period = now()->format('Y-m');
        $inMyProperties = fn ($q) => $q->whereIn('property_id', $propertyIds);

        $properties = Property::visible($propertyIds)->withCount([
            'units',
            'units as occupied_count' => fn ($q) => $q->where('status', 'occupied'),
        ])->orderBy('name')->get();

        $missingReadings = Unit::whereIn('property_id', $propertyIds)->where('status', 'occupied')
            ->whereDoesntHave('meterReadings', fn ($q) => $q->where('period', $period))
            ->orderBy('code')->get();

        $repairs = MaintenanceRequest::whereHas('unit', $inMyProperties)
            ->whereNotIn('status', ['closed', 'resolved'])
            ->with('unit')->latest()->get();

        $unpaid = Invoice::where('period', $period)->where('balance_cents', '>', 0)
            ->whereHas('lease.unit', $inMyProperties)
            ->with('lease.unit', 'lease.tenant.user')->orderByDesc('balance_cents')->get();

        $cards = [
            ['Houses', (string) $properties->sum('units_count'), $properties->count().' '.str('property')->plural($properties->count()), 'building-office-2'],
            ['Water readings to do', (string) $missingReadings->count(), 'this month', 'beaker'],
            ['Open repairs', (string) $repairs->count(), $repairs->where('priority', 'high')->count().' high priority', 'wrench-screwdriver'],
            ['Tenants owing', (string) $unpaid->count(), Money::format((int) $unpaid->sum('balance_cents')), 'exclamation-circle'],
        ];

        return view('dashboards.caretaker', compact('cards', 'properties', 'missingReadings', 'repairs', 'unpaid'));
    }

    public function tenant(Request $request, CurrentAccount $current): View
    {
        $lease = Lease::with('unit.property')
            ->whereIn('status', ['active', 'notice'])
            ->whereHas('tenant', fn ($q) => $q->where('user_id', $request->user()->id))
            ->first();

        $invoice = $lease?->invoices()->with('items')->latest('period')->first();
        $payments = $lease ? Payment::where('lease_id', $lease->id)->where('status', 'matched')->latest('paid_at')->limit(5)->get() : collect();
        $repairs = $lease ? MaintenanceRequest::where('unit_id', $lease->unit_id)->latest()->limit(5)->get() : collect();

        return view('dashboards.tenant', [
            'lease' => $lease,
            'invoice' => $invoice,
            'balance' => $lease?->balanceCents() ?? 0,
            'payments' => $payments,
            'repairs' => $repairs,
            'account' => $current->account(),
        ]);
    }
}
