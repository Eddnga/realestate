<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Trends for the landlord's analytics page. Everything is account-scoped by the models' global scope,
 * optionally narrowed to one property. Rows are loaded once and grouped in PHP so it works the same on
 * MySQL and SQLite; a landlord's data is small enough for that.
 */
class AnalyticsService
{
    public function build(int $months = 12, ?int $propertyId = null): array
    {
        $now = CarbonImmutable::now();
        $start = $now->startOfMonth()->subMonths($months - 1);
        $periods = collect(range(0, $months - 1))->map(fn ($i) => $start->addMonths($i));

        $units = Unit::when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->get(['id', 'property_id', 'code', 'type', 'rent_cents', 'created_at']);
        $unitIds = $units->pluck('id');

        $leases = Lease::with('tenant.user:id,name')->whereIn('unit_id', $unitIds)
            ->get(['id', 'unit_id', 'tenant_id', 'start_date', 'end_date', 'status', 'rent_cents']);
        $leaseIds = $leases->pluck('id');
        $leaseUnit = $leases->pluck('unit_id', 'id');
        $unitProperty = $units->pluck('property_id', 'id');

        $invoices = Invoice::whereIn('lease_id', $leaseIds)->whereNotIn('status', ['void', 'draft'])
            ->get(['id', 'lease_id', 'period', 'due_date', 'total_cents', 'balance_cents']);

        $payments = Payment::whereIn('lease_id', $leaseIds)->where('status', 'matched')
            ->where('paid_at', '>=', $start)->get(['lease_id', 'amount_cents', 'method', 'paid_at']);

        $readings = MeterReading::whereIn('unit_id', $unitIds)->where('period', '>=', $start->format('Y-m'))
            ->get(['unit_id', 'period', 'usage', 'amount_cents']);

        $repairs = MaintenanceRequest::whereIn('unit_id', $unitIds)->where('created_at', '>=', $start)
            ->get(['unit_id', 'category', 'status', 'cost_cents', 'created_at', 'resolved_at']);

        // ---- Month by month ----
        $series = $periods->map(function (CarbonImmutable $m) use ($now, $units, $leases, $invoices, $payments, $readings, $repairs) {
            $key = $m->format('Y-m');
            $end = $m->endOfMonth()->min($now);

            $monthInvoices = $invoices->where('period', $key);
            $billed = (int) $monthInvoices->sum('total_cents');
            $unpaid = (int) $monthInvoices->sum('balance_cents');

            $total = $units->filter(fn ($u) => $u->created_at <= $end)->count();
            $occupied = $leases->filter(fn ($l) => $l->start_date <= $end && (! $l->end_date || $l->end_date > $end))->pluck('unit_id')->unique()->count();

            $fixed = $repairs->filter(fn ($r) => $r->resolved_at && $r->resolved_at->format('Y-m') === $key);

            return [
                'period' => $key,
                'label' => $m->format('M y'),
                'billed' => $billed,
                'collected' => (int) $payments->filter(fn ($p) => $p->paid_at->format('Y-m') === $key)->sum('amount_cents'),
                // Share of THIS month's bills that has been paid so far (late payments count)
                'collection_rate' => $billed > 0 ? round(($billed - $unpaid) / $billed * 100, 1) : null,
                'unpaid' => $unpaid,
                'units' => $total,
                'occupied' => $occupied,
                'occupancy' => $total > 0 ? round($occupied / $total * 100, 1) : null,
                'move_ins' => $leases->filter(fn ($l) => $l->start_date->format('Y-m') === $key)->count(),
                'move_outs' => $leases->filter(fn ($l) => $l->end_date && $l->status === 'ended' && $l->end_date->format('Y-m') === $key)->count(),
                'water_usage' => (int) $readings->where('period', $key)->sum('usage'),
                'water_cents' => (int) $readings->where('period', $key)->sum('amount_cents'),
                'repairs_opened' => $repairs->filter(fn ($r) => $r->created_at->format('Y-m') === $key)->count(),
                'repairs_cost' => (int) $repairs->filter(fn ($r) => $r->created_at->format('Y-m') === $key)->sum('cost_cents'),
                'fix_days' => $fixed->isNotEmpty() ? round($fixed->avg(fn ($r) => $r->created_at->diffInHours($r->resolved_at) / 24), 1) : null,
            ];
        })->values();

        $current = $series->last();
        $previous = $series->count() > 1 ? $series[$series->count() - 2] : null;

        // ---- Right now ----
        $openBalance = (int) $invoices->sum('balance_cents');
        $activeLeases = $leases->filter(fn ($l) => in_array($l->status, ['active', 'notice']));
        $occupiedNow = $activeLeases->pluck('unit_id')->unique();
        $vacantRentLost = (int) $units->whereNotIn('id', $occupiedNow)->sum('rent_cents'); // per month
        $movedOut12 = $leases->filter(fn ($l) => $l->status === 'ended' && $l->end_date && $l->end_date >= $now->subYear())->count();
        $endedLeases = $leases->filter(fn ($l) => $l->status === 'ended' && $l->end_date);
        $allFixed = $repairs->filter(fn ($r) => $r->resolved_at);

        $kpis = [
            'collected' => $current['collected'],
            'collected_change' => $this->change($current['collected'], $previous['collected'] ?? null),
            'collection_rate' => $current['collection_rate'],
            'collection_rate_prev' => $previous['collection_rate'] ?? null,
            'occupancy' => $units->count() ? round($occupiedNow->count() / $units->count() * 100, 1) : null,
            'units' => $units->count(),
            'occupied' => $occupiedNow->count(),
            'arrears' => $openBalance,
            'arrears_leases' => $invoices->where('balance_cents', '>', 0)->pluck('lease_id')->unique()->count(),
            'vacant_rent' => $vacantRentLost,
            'turnover' => $units->count() ? round($movedOut12 / $units->count() * 100, 1) : null,
            'avg_stay_months' => $endedLeases->isNotEmpty() ? round($endedLeases->avg(fn ($l) => $l->start_date->diffInDays($l->end_date) / 30.44), 1) : null,
            'fix_days' => $allFixed->isNotEmpty() ? round($allFixed->avg(fn ($r) => $r->created_at->diffInHours($r->resolved_at) / 24), 1) : null,
            'open_repairs' => MaintenanceRequest::whereIn('unit_id', $unitIds)->whereNotIn('status', ['resolved', 'closed', 'rejected'])->count(),
        ];

        // ---- Breakdowns ----
        $rangeKeys = $periods->map->format('Y-m')->all();

        $byProperty = Property::when($propertyId, fn ($q) => $q->whereKey($propertyId))->orderBy('name')->get(['id', 'name'])
            ->map(function ($p) use ($units, $occupiedNow, $invoices, $payments, $leaseUnit, $unitProperty, $rangeKeys) {
                $pUnits = $units->where('property_id', $p->id);
                $inProperty = fn ($leaseId) => ($unitProperty[$leaseUnit[$leaseId] ?? 0] ?? null) === $p->id;
                $pInvoices = $invoices->filter(fn ($i) => $inProperty($i->lease_id));
                $billed = (int) $pInvoices->whereIn('period', $rangeKeys)->sum('total_cents');
                $unpaidInRange = (int) $pInvoices->whereIn('period', $rangeKeys)->sum('balance_cents');

                return [
                    'name' => $p->name,
                    'units' => $pUnits->count(),
                    'occupancy' => $pUnits->count() ? round($pUnits->whereIn('id', $occupiedNow)->count() / $pUnits->count() * 100) : null,
                    'billed' => $billed,
                    'collected' => (int) $payments->filter(fn ($x) => $inProperty($x->lease_id))->sum('amount_cents'),
                    'collection_rate' => $billed ? round(($billed - $unpaidInRange) / $billed * 100, 1) : null,
                    'arrears' => (int) $pInvoices->sum('balance_cents'),
                ];
            })->values();

        $byType = $units->groupBy(fn ($u) => $u->type ?: 'Other')->map(fn ($g, $type) => [
            'type' => $type,
            'units' => $g->count(),
            'vacant' => $g->whereNotIn('id', $occupiedNow)->count(),
            'avg_rent' => (int) round($g->avg('rent_cents')),
        ])->sortByDesc('units')->values();

        $methods = $payments->groupBy('method')->map(fn ($g, $m) => ['method' => $m, 'cents' => (int) $g->sum('amount_cents'), 'count' => $g->count()])
            ->sortByDesc('cents')->values();

        $repairCategories = $repairs->groupBy('category')->map(fn ($g, $c) => ['category' => $c, 'count' => $g->count(), 'cost' => (int) $g->sum('cost_cents')])
            ->sortByDesc('count')->values();

        $owing = $invoices->where('balance_cents', '>', 0)->groupBy('lease_id')->map(function ($g, $leaseId) use ($leases, $units, $now) {
            $lease = $leases->firstWhere('id', $leaseId);
            $oldest = $g->min('due_date');

            return [
                'unit' => $units->firstWhere('id', $lease?->unit_id)?->code,
                'tenant' => $lease?->tenant?->user?->name,
                'balance' => (int) $g->sum('balance_cents'),
                'months' => $g->count(),
                'days_late' => $oldest ? max(0, (int) CarbonImmutable::parse($oldest)->diffInDays($now, false)) : 0,
                'moved_out' => $lease?->status === 'ended',
            ];
        })->sortByDesc('balance')->take(8)->values();

        return [
            'series' => $series,
            'kpis' => $kpis,
            'byProperty' => $byProperty,
            'byType' => $byType,
            'methods' => $methods,
            'repairCategories' => $repairCategories,
            'owing' => $owing,
            'insights' => $this->insights($series, $kpis, $byProperty, $byType),
        ];
    }

    private function change(int $now, ?int $before): ?float
    {
        return $before ? round(($now - $before) / $before * 100, 1) : null;
    }

    /** Plain-language observations that point at a decision. Only says what the numbers support. */
    private function insights(Collection $series, array $k, Collection $byProperty, Collection $byType): array
    {
        $out = [];
        $rates = $series->pluck('collection_rate')->filter(fn ($v) => $v !== null)->values();

        // Compare the last complete month with the average of the three before it
        if ($rates->count() >= 4) {
            $last = $rates[$rates->count() - 2];
            $before = $rates->slice(-5, 3)->avg();
            if ($before && $last < $before - 5) {
                $out[] = ['warn', "Collection slipped: last month's bills are {$last}% paid, against about ".round($before)."% in the months before. Send reminders or check who's behind."];
            } elseif ($before && $last > $before + 5) {
                $out[] = ['good', "Collection improved: last month's bills are {$last}% paid, up from about ".round($before).'%.'];
            }
        }

        if ($k['vacant_rent'] > 0 && $k['units'] > 0) {
            $out[] = ['info', ($k['units'] - $k['occupied']).' empty '.str('unit')->plural($k['units'] - $k['occupied']).' '.(($k['units'] - $k['occupied']) === 1 ? 'is' : 'are').' '
                .'leaving '.\App\Support\Money::format($k['vacant_rent']).' a month in rent unbilled.'];
        }

        $worstType = $byType->filter(fn ($t) => $t['units'] >= 3)->sortByDesc(fn ($t) => $t['vacant'] / $t['units'])->first();
        if ($worstType && $worstType['vacant'] / $worstType['units'] >= 0.3) {
            $out[] = ['warn', "{$worstType['type']} units are the hardest to fill: {$worstType['vacant']} of {$worstType['units']} empty. Their price (avg ".\App\Support\Money::format($worstType['avg_rent']).') may be above the market.'];
        }

        $worstProperty = $byProperty->filter(fn ($p) => $p['collection_rate'] !== null)->sortBy('collection_rate')->first();
        if ($byProperty->count() > 1 && $worstProperty && $worstProperty['collection_rate'] < 85) {
            $out[] = ['warn', "{$worstProperty['name']} collects the least: {$worstProperty['collection_rate']}% of bills paid in this period."];
        }

        if ($k['turnover'] !== null && $k['turnover'] >= 30) {
            $out[] = ['warn', "High turnover: {$k['turnover']}% of units changed tenant in the last 12 months. Each move-out costs repairs and empty weeks."];
        }

        if ($k['fix_days'] !== null && $k['fix_days'] > 7) {
            $out[] = ['info', "Repairs take {$k['fix_days']} days on average to fix. Slow repairs are a common reason tenants leave."];
        }

        return $out;
    }
}
