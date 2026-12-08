<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\User;
use App\Support\CurrentAccount;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Payments recorded by hand (M-Pesa code typed in, cash, bank) until the Daraja integration lands.
 * A landlord's entry counts straight away; a caretaker's waits for the landlord's approval.
 */
class PaymentService
{
    public const METHODS = ['mpesa' => 'M-Pesa', 'cash' => 'Cash', 'bank' => 'Bank transfer'];

    public function __construct(private BillingService $billing, private SmsSender $sms, private CurrentAccount $current) {}

    public static function label(string $method): string
    {
        return match ($method) {
            'stk', 'paybill', 'qr_stk', 'mpesa' => 'M-Pesa',
            default => self::METHODS[$method] ?? ucfirst($method),
        };
    }

    public function record(Lease $lease, int $amountCents, string $method, string $paidAt, ?string $reference, ?string $note, User $by, bool $needsApproval, ?string $proofPath = null): Payment
    {
        $payment = DB::transaction(fn () => Payment::create([
            'lease_id' => $lease->id,
            'amount_cents' => $amountCents,
            'method' => $method,
            'mpesa_code' => $method === 'mpesa' && $reference ? strtoupper($reference) : null,
            'account_ref' => $method !== 'mpesa' ? $reference : $lease->unit->code,
            'status' => $needsApproval ? 'pending_approval' : 'matched',
            'matched_by' => 'manual',
            'recorded_by' => $by->id,
            'note' => $note,
            'proof_path' => $proofPath,
            'paid_at' => $paidAt,
        ]));

        if (! $needsApproval) {
            $this->settle($payment);
        }

        return $payment;
    }

    public function approve(Payment $payment): void
    {
        $payment->update(['status' => 'matched']);
        $this->settle($payment);
    }

    public function reject(Payment $payment, ?string $reason): void
    {
        $payment->update(['status' => 'rejected', 'note' => trim(($payment->note ? $payment->note.' · ' : '').'Rejected'.($reason ? ': '.$reason : ''))]);
    }

    /** Put the money on the tenant's invoices and send a receipt SMS. */
    private function settle(Payment $payment): void
    {
        $lease = $payment->lease()->with('unit', 'tenant.user')->first();
        $this->billing->applyCredit($lease);

        $phone = $lease->tenant->user->phone;
        if ($phone) {
            $balance = (int) $lease->invoices()->whereNotIn('status', ['void', 'draft'])->sum('balance_cents');
            $ref = $payment->mpesa_code ? " ({$payment->mpesa_code})" : '';
            $this->sms->send(
                $phone,
                'Received '.Money::format($payment->amount_cents).$ref." for {$lease->unit->code}. Balance: ".Money::format($balance).'. Thank you.',
                $this->current->id(),
                'receipt',
            );
        }
    }
}
