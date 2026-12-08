<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\CurrentAccount;
use App\Support\Money;

/**
 * Daily rent reminders (a few days before the due date and on chosen days after it)
 * and the automatic late fee, using each landlord's settings.
 */
class ReminderService
{
    public function __construct(private SmsSender $sms, private CurrentAccount $current, private BillingService $billing) {}

    /** @return array{reminders:int, late_fees:int} */
    public function runForAllAccounts(): array
    {
        $totals = ['reminders' => 0, 'late_fees' => 0];

        Account::whereIn('status', ['trial', 'active', 'grace'])->each(function (Account $account) use (&$totals) {
            $r = $this->current->runAs($account, fn () => $this->run($account));
            $totals['reminders'] += $r['reminders'];
            $totals['late_fees'] += $r['late_fees'];
        });

        return $totals;
    }

    /** @return array{reminders:int, late_fees:int} */
    public function run(Account $account): array
    {
        $today = today();
        $before = (int) $account->reminder_days_before;
        $after = $account->reminderDaysAfter();
        $counts = ['reminders' => 0, 'late_fees' => 0];

        Invoice::with('lease.unit', 'lease.tenant.user')
            ->whereIn('status', ['open', 'partial'])->where('balance_cents', '>', 0)
            ->each(function (Invoice $invoice) use ($account, $today, $before, $after, &$counts) {
                $days = (int) $invoice->due_date->startOfDay()->diffInDays($today, false); // negative = before due
                $sent = $invoice->reminders_sent ?? [];

                // Late fee, once per invoice
                if ($days >= $account->late_fee_after_days && ! $invoice->late_fee_applied_at
                    && ($fee = $account->lateFeeFor($invoice->total_cents)) > 0) {
                    InvoiceItem::create(['invoice_id' => $invoice->id, 'type' => 'penalty',
                        'description' => "Late payment fee ({$days} days late)", 'amount_cents' => $fee]);
                    $invoice->late_fee_applied_at = now();
                    $invoice->save();
                    $this->billing->recalculate($invoice);
                    $invoice->refresh();
                    $counts['late_fees']++;
                }

                $key = null;
                if ($before > 0 && $days === -$before) {
                    $key = 'before';
                } elseif ($days > 0 && in_array($days, $after, true)) {
                    $key = "after:{$days}";
                }

                if (! $key || in_array($key, $sent, true)) {
                    return;
                }

                $phone = $invoice->lease->tenant->user->phone;
                if ($phone) {
                    $this->sms->send($phone, $this->message($account, $invoice, $days), $account->id, 'reminder');
                    $counts['reminders']++;
                }

                $invoice->update(['reminders_sent' => [...$sent, $key]]);
            });

        return $counts;
    }

    /** One-off reminder sent by hand (caretaker's "Send reminder"). */
    public function remindNow(Invoice $invoice): bool
    {
        $invoice->loadMissing('lease.unit', 'lease.tenant.user');
        $phone = $invoice->lease->tenant->user->phone;
        if (! $phone || $invoice->balance_cents <= 0) {
            return false;
        }

        $days = (int) $invoice->due_date->startOfDay()->diffInDays(today(), false);
        $this->sms->send($phone, $this->message($this->current->account(), $invoice, $days), $this->current->id(), 'reminder_manual');

        return true;
    }

    private function message(Account $account, Invoice $invoice, int $days): string
    {
        $first = explode(' ', $invoice->lease->tenant->user->name)[0];
        $amount = Money::format($invoice->balance_cents);
        $code = $invoice->lease->unit->code;
        $pay = $account->paybill_display ? " Paybill {$account->paybill_display}, account {$code}." : '';

        return match (true) {
            $days < 0 => "Hi {$first}, a reminder that {$amount} rent for {$code} is due on ".$invoice->due_date->format('j M').".{$pay}",
            $days === 0 => "Hi {$first}, your rent of {$amount} for {$code} is due today.{$pay}",
            default => "Hi {$first}, your rent for {$code} is {$days} ".($days === 1 ? 'day' : 'days')." late. Balance {$amount}.{$pay} Please pay or talk to your landlord.",
        };
    }
}
