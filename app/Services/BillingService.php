<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Lease;
use App\Models\MeterReading;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Unit;
use App\Support\CurrentAccount;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Monthly invoices and how payments settle them.
 *
 * Invoice = rent + garbage fee + water (from the month's meter reading) + recurring charges,
 * plus the deposit on a tenant's first invoice. Statuses: draft (waiting for a water reading),
 * open, partial, paid, void. Balances are always worked out from payment allocations.
 */
class BillingService
{
    public function __construct(private SmsSender $sms, private CurrentAccount $current) {}

    public static function currentPeriod(): string
    {
        return now()->format('Y-m');
    }

    public static function dueDate(string $period, int $billingDay): CarbonImmutable
    {
        $month = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01');

        return $month->day(min($billingDay, $month->daysInMonth));
    }

    /** Create this month's invoice for one lease (does nothing if it already exists). */
    public function generateForLease(Lease $lease, string $period, bool $notify = true): ?Invoice
    {
        if (Invoice::where('lease_id', $lease->id)->where('period', $period)->exists()) {
            return null;
        }

        $lease->loadMissing('unit.property', 'charges', 'tenant.user');
        $unit = $lease->unit;
        $property = $unit->property;

        $invoice = DB::transaction(function () use ($lease, $period, $unit, $property) {
            $invoice = Invoice::create([
                'lease_id' => $lease->id,
                'period' => $period,
                'due_date' => self::dueDate($period, $lease->billing_day),
                'status' => 'open',
            ]);

            $monthName = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->format('F');
            $this->addItem($invoice, 'rent', "Rent for {$monthName}", $lease->rent_cents);

            if ($unit->garbage_fee_cents > 0) {
                $this->addItem($invoice, 'garbage', 'Garbage collection', $unit->garbage_fee_cents);
            }

            // Water: the month's reading, or the property's rule when it's missing
            $reading = $this->billableReading($unit, $period);
            if ($reading) {
                $this->addWaterFromReading($invoice, $reading);
            } elseif ($property->water_rate_cents > 0) {
                if ($property->missing_reading_rule === 'average') {
                    $estimate = $this->averageUsage($unit, $period);
                    $amount = max((int) round($estimate * $property->water_rate_cents), $property->water_min_charge_cents);
                    if ($amount > 0) {
                        $this->addItem($invoice, 'water', 'Water (estimate, reading pending)', $amount);
                    }
                } else {
                    $invoice->status = 'draft'; // sent once the reading is recorded
                }
            }

            // Monthly charges (parking...) every time; one-off charges (e.g. a repair) once
            foreach ($lease->charges as $charge) {
                $this->addItem($invoice, 'charge', $charge->name, $charge->amount_cents);
                if (! $charge->recurring) {
                    $charge->delete();
                }
            }

            // Deposit goes on a new tenant's first invoice (moved in this month or last)
            $isFirst = ! Invoice::where('lease_id', $lease->id)->where('id', '!=', $invoice->id)->exists();
            $isNew = $lease->start_date->gte(CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->subMonth());
            if ($isFirst && $isNew && $lease->deposit_cents > 0) {
                $this->addItem($invoice, 'deposit', 'Deposit', $lease->deposit_cents);
            }

            $invoice->save();
            $this->recalculate($invoice);

            return $invoice;
        });

        if ($invoice->status !== 'draft') {
            $this->applyCredit($lease);
            if ($notify) {
                $this->notifyInvoice($invoice->fresh());
            }
        }

        return $invoice->fresh();
    }

    /**
     * Invoices for every active lease whose billing day has come this month.
     * $all = true bills every active lease now (the "Generate now" button).
     *
     * @return int number of invoices created
     */
    public function generateDue(?string $period = null, bool $all = false, bool $notify = true): int
    {
        $period ??= self::currentPeriod();
        $endOfPeriod = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->endOfMonth();
        $created = 0;

        Lease::whereIn('status', ['active', 'notice'])
            ->whereDate('start_date', '<=', $endOfPeriod)
            ->when(! $all, fn ($q) => $q->where('billing_day', '<=', now()->day))
            ->whereDoesntHave('invoices', fn ($q) => $q->where('period', $period))
            ->with('unit.property', 'charges', 'tenant.user')
            ->chunkById(100, function ($leases) use ($period, $notify, &$created) {
                foreach ($leases as $lease) {
                    if ($this->generateForLease($lease, $period, $notify)) {
                        $created++;
                    }
                }
            });

        return $created;
    }

    /** Daily job: every landlord account that isn't suspended. */
    public function generateDueForAllAccounts(): int
    {
        $total = 0;

        Account::where('status', '!=', 'suspended')->each(function (Account $account) use (&$total) {
            $total += $this->current->runAs($account, fn () => $this->generateDue());
        });

        return $total;
    }

    /** A reading was saved or confirmed: put the actual water charge on that month's invoice. */
    public function applyReading(MeterReading $reading): void
    {
        if ($reading->status === 'flagged') {
            return;
        }

        $lease = Lease::where('unit_id', $reading->unit_id)->whereIn('status', ['active', 'notice'])->first();
        $invoice = $lease ? Invoice::where('lease_id', $lease->id)->where('period', $reading->period)->first() : null;

        if (! $invoice || $invoice->status === 'void') {
            return; // the invoice will pick the reading up when it's generated
        }

        $wasDraft = $invoice->status === 'draft';

        DB::transaction(function () use ($invoice, $reading, $wasDraft) {
            $invoice->items()->where('type', 'water')->delete();
            $this->addWaterFromReading($invoice, $reading);

            if ($wasDraft) {
                $invoice->update(['status' => 'open']);
            }
            $this->recalculate($invoice);
        });

        $this->applyCredit($lease);

        if ($wasDraft) {
            $this->notifyInvoice($invoice->fresh());
        }
    }

    /** Spread any unallocated money the tenant has paid over their oldest unpaid invoices. */
    public function applyCredit(Lease $lease): void
    {
        DB::transaction(function () use ($lease) {
            $payments = Payment::where('lease_id', $lease->id)->where('status', 'matched')
                ->withSum('allocations', 'amount_cents')->orderBy('paid_at')->get()
                ->map(fn (Payment $p) => [$p, $p->amount_cents - (int) $p->allocations_sum_amount_cents])
                ->filter(fn ($row) => $row[1] > 0);

            if ($payments->isEmpty()) {
                return;
            }

            $invoices = Invoice::where('lease_id', $lease->id)
                ->whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)
                ->orderBy('period')->get();

            foreach ($invoices as $invoice) {
                foreach ($payments as $key => [$payment, $left]) {
                    if ($invoice->balance_cents <= 0) {
                        break;
                    }
                    if ($left <= 0) {
                        continue;
                    }

                    $take = min($left, $invoice->balance_cents);
                    PaymentAllocation::create(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'amount_cents' => $take]);
                    $payments[$key] = [$payment, $left - $take];
                    $invoice->balance_cents -= $take;
                }
                $this->recalculate($invoice);
            }
        });
    }

    /** Money the tenant has paid that isn't on any invoice yet (shows as credit). */
    public function creditCents(Lease $lease): int
    {
        $paid = (int) Payment::where('lease_id', $lease->id)->where('status', 'matched')->sum('amount_cents');
        $allocated = (int) PaymentAllocation::whereIn('payment_id', Payment::where('lease_id', $lease->id)->select('id'))->sum('amount_cents');

        return max(0, $paid - $allocated);
    }

    /** A one-off charge: on this month's invoice if it's still open, otherwise on the next one. */
    public function chargeOnce(Lease $lease, string $description, int $amountCents): void
    {
        $invoice = Invoice::where('lease_id', $lease->id)->where('period', self::currentPeriod())
            ->whereIn('status', ['draft', 'open', 'partial'])->first();

        if ($invoice) {
            $this->addItem($invoice, 'charge', $description, $amountCents);
            $this->recalculate($invoice);
            $this->applyCredit($lease);
        } else {
            \App\Models\Charge::create(['lease_id' => $lease->id, 'name' => $description, 'amount_cents' => $amountCents, 'recurring' => false]);
        }
    }

    public function void(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $leaseId = $invoice->lease_id;
            PaymentAllocation::where('invoice_id', $invoice->id)->delete(); // money goes back to credit
            $invoice->update(['status' => 'void', 'balance_cents' => 0]);
            $this->applyCredit(Lease::findOrFail($leaseId));
        });
    }

    public function recalculate(Invoice $invoice): void
    {
        $total = (int) $invoice->items()->sum('amount_cents');
        $paid = (int) PaymentAllocation::where('invoice_id', $invoice->id)->sum('amount_cents');
        $balance = max(0, $total - $paid);

        $status = match (true) {
            in_array($invoice->status, ['void', 'draft'], true) => $invoice->status,
            $balance === 0 && $total > 0 => 'paid',
            $paid > 0 => 'partial',
            default => 'open',
        };

        $invoice->forceFill(['total_cents' => $total, 'balance_cents' => $balance, 'status' => $status])->save();
    }

    private function addItem(Invoice $invoice, string $type, string $description, int $amount, ?int $readingId = null): void
    {
        InvoiceItem::create([
            'invoice_id' => $invoice->id, 'type' => $type, 'description' => $description,
            'amount_cents' => $amount, 'meter_reading_id' => $readingId,
        ]);
    }

    private function addWaterFromReading(Invoice $invoice, MeterReading $r): void
    {
        $this->addItem(
            $invoice, 'water',
            "Water: {$r->previous} to {$r->current} = {$r->usage} ".($r->usage === 1 ? 'unit' : 'units').' × '.Money::format($r->rate_cents),
            $r->amount_cents, $r->id,
        );
        $r->update(['status' => 'billed']);
    }

    private function billableReading(Unit $unit, string $period): ?MeterReading
    {
        return MeterReading::where('unit_id', $unit->id)->where('period', $period)
            ->whereIn('status', ['recorded', 'confirmed', 'billed'])->first();
    }

    private function averageUsage(Unit $unit, string $beforePeriod): float
    {
        return (float) MeterReading::where('unit_id', $unit->id)->where('period', '<', $beforePeriod)
            ->orderByDesc('period')->limit(3)->pluck('usage')->avg();
    }

    private function notifyInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing('lease.unit', 'lease.tenant.user', 'items');
        $phone = $invoice->lease->tenant->user->phone;
        if (! $phone || $invoice->balance_cents <= 0) {
            return;
        }

        $account = $this->current->account();
        $month = CarbonImmutable::createFromFormat('Y-m-d', $invoice->period.'-01')->format('M');
        $parts = $invoice->items->map(fn ($i) => strtolower(explode(':', $i->description)[0]))
            ->map(fn ($d) => str_starts_with($d, 'rent') ? 'rent' : $d)->unique()->join(', ');
        $paybill = $account?->paybill_display ? " Paybill {$account->paybill_display}, account {$invoice->lease->unit->code}." : '';

        $this->sms->send(
            $phone,
            "{$month} invoice ".Money::format($invoice->balance_cents)." ({$parts}) due ".$invoice->due_date->format('j M').".{$paybill}",
            $account?->id,
            'invoice',
        );
    }
}
