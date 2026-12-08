<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Numbers for the reports page, exports and statements. All amounts in cents. */
class ReportService
{
    /** Billed and collected per month, oldest first. */
    public function monthly(int $months = 12): Collection
    {
        $from = now()->startOfMonth()->subMonths($months - 1);
        $rows = Invoice::whereNotIn('status', ['void', 'draft'])
            ->where('period', '>=', $from->format('Y-m'))
            ->groupBy('period')
            ->selectRaw('period, SUM(total_cents) as billed, SUM(total_cents - balance_cents) as collected')
            ->get()->keyBy('period');

        return collect(range(0, $months - 1))->map(function ($i) use ($from, $rows) {
            $p = $from->copy()->addMonths($i)->format('Y-m');

            return [
                'period' => $p,
                'label' => CarbonImmutable::createFromFormat('Y-m-d', $p.'-01')->format('M'),
                'billed' => (int) ($rows[$p]->billed ?? 0),
                'collected' => (int) ($rows[$p]->collected ?? 0),
            ];
        });
    }

    /** Unpaid money by how late it is. */
    public function ageing(): array
    {
        $buckets = ['Not due yet' => 0, '1–30 days' => 0, '31–60 days' => 0, '61–90 days' => 0, 'Over 90 days' => 0];

        Invoice::whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)
            ->get(['due_date', 'balance_cents'])
            ->each(function ($inv) use (&$buckets) {
                $late = (int) $inv->due_date->startOfDay()->diffInDays(today(), false);
                $key = match (true) {
                    $late <= 0 => 'Not due yet',
                    $late <= 30 => '1–30 days',
                    $late <= 60 => '31–60 days',
                    $late <= 90 => '61–90 days',
                    default => 'Over 90 days',
                };
                $buckets[$key] += $inv->balance_cents;
            });

        return $buckets;
    }

    /** Per property: rooms, occupancy, billed/collected this month, repair spend this year. */
    public function byProperty(string $period): Collection
    {
        $money = Invoice::where('invoices.period', $period)->whereNotIn('invoices.status', ['void', 'draft'])
            ->join('leases', 'leases.id', '=', 'invoices.lease_id')
            ->join('units', 'units.id', '=', 'leases.unit_id')
            ->groupBy('units.property_id')
            ->selectRaw('units.property_id as pid, SUM(invoices.total_cents) as billed, SUM(invoices.balance_cents) as owing')
            ->get()->keyBy('pid');

        $repairs = MaintenanceRequest::whereIn('maintenance_requests.status', ['resolved', 'closed'])
            ->where('maintenance_requests.charge_to', 'landlord')
            ->whereYear('maintenance_requests.resolved_at', now()->year)
            ->join('units', 'units.id', '=', 'maintenance_requests.unit_id')
            ->groupBy('units.property_id')
            ->selectRaw('units.property_id as pid, SUM(maintenance_requests.cost_cents) as spent')
            ->pluck('spent', 'pid');

        return Property::withCount(['units', 'units as occupied_count' => fn ($q) => $q->where('status', 'occupied')])
            ->orderBy('name')->get()
            ->map(fn (Property $p) => [
                'name' => $p->name,
                'units' => $p->units_count,
                'occupied' => $p->occupied_count,
                'occupancy' => $p->units_count ? (int) round($p->occupied_count / $p->units_count * 100) : 0,
                'billed' => (int) ($money[$p->id]->billed ?? 0),
                'collected' => (int) (($money[$p->id]->billed ?? 0) - ($money[$p->id]->owing ?? 0)),
                'owing' => (int) ($money[$p->id]->owing ?? 0),
                'repairs' => (int) ($repairs[$p->id] ?? 0),
            ]);
    }

    /** Current tenants with what they pay and owe. */
    public function rentRoll(): Collection
    {
        $leases = Lease::with('unit.property', 'unit.unitType', 'tenant.user')->whereIn('status', ['active', 'notice'])->get();
        $owing = Invoice::whereIn('lease_id', $leases->pluck('id'))->whereIn('status', ['open', 'partial'])
            ->groupBy('lease_id')->selectRaw('lease_id, SUM(balance_cents) as bal')->pluck('bal', 'lease_id');

        return $leases->sortBy(fn ($l) => $l->unit->code)->values()->map(fn (Lease $l) => [
            'property' => $l->unit->property->name,
            'unit' => $l->unit->code,
            'type' => $l->unit->unitType?->name ?? $l->unit->type,
            'tenant' => $l->tenant->user->name,
            'phone' => $l->tenant->user->phone,
            'since' => $l->start_date->toDateString(),
            'rent' => $l->rent_cents,
            'garbage' => $l->unit->garbage_fee_cents,
            'deposit' => $l->deposit_cents,
            'balance' => (int) ($owing[$l->id] ?? 0),
            'lease_id' => $l->id,
        ]);
    }

    /** Statement lines for one lease: invoices (debit) and payments (credit) with a running balance. */
    public function statement(Lease $lease): Collection
    {
        $lines = collect();

        Invoice::with('items')->where('lease_id', $lease->id)->whereNotIn('status', ['void', 'draft'])->get()
            ->each(function (Invoice $inv) use ($lines) {
                foreach ($inv->items as $item) {
                    $lines->push(['date' => $inv->due_date->copy()->subDay(), 'text' => $item->description,
                        'ref' => 'INV-'.str_pad($inv->id, 5, '0', STR_PAD_LEFT), 'debit' => $item->amount_cents, 'credit' => 0]);
                }
            });

        Payment::where('lease_id', $lease->id)->where('status', 'matched')->get()
            ->each(fn (Payment $p) => $lines->push(['date' => $p->paid_at, 'text' => 'Payment, '.PaymentService::label($p->method),
                'ref' => $p->mpesa_code ?? $p->account_ref ?? 'PAY-'.$p->id, 'debit' => 0, 'credit' => $p->amount_cents]));

        $running = 0;

        return $lines->sortBy(fn ($l) => $l['date']->timestamp)->values()->map(function ($l) use (&$running) {
            $running += $l['debit'] - $l['credit'];

            return $l + ['balance' => $running];
        });
    }

    /** How a payment was spread over invoices (for the receipt). */
    public function allocations(Payment $payment): Collection
    {
        return PaymentAllocation::with('invoice')->where('payment_id', $payment->id)->get();
    }
}
