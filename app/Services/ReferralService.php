<?php

namespace App\Services;

use App\Models\Account;
use App\Models\ReferralCommission;
use App\Models\ReferralPartner;
use App\Models\Subscription;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/** Partner rev share: who brought an account in, and what they've earned from its subscription payments. */
class ReferralService
{
    public function findActive(?string $code): ?ReferralPartner
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : ReferralPartner::where('code', $code)->where('status', 'active')->first();
    }

    public function attach(Account $account, ?ReferralPartner $partner): void
    {
        $account->forceFill([
            'referral_partner_id' => $partner?->id,
            'referred_at' => $partner ? ($account->referred_at ?? now()) : null,
        ])->save();
    }

    /** Called when a subscription is paid. Returns the commission, or null if nobody earns on it. */
    public function commissionFor(Subscription $sub): ?ReferralCommission
    {
        $account = $sub->account()->first();
        $partner = $account?->referralPartner;

        if (! $partner || $sub->amount_cents <= 0 || ! $partner->earnsOn($account, $sub->created_at ?? now())) {
            return null;
        }

        return ReferralCommission::firstOrCreate(['subscription_id' => $sub->id], [
            'referral_partner_id' => $partner->id,
            'account_id' => $account->id,
            'base_cents' => $sub->amount_cents,
            'rate_bps' => $partner->rate_bps,
            'commission_cents' => intdiv($sub->amount_cents * $partner->rate_bps + 5000, 10000), // rounded to the cent
            'status' => 'pending',
        ]);
    }

    /** Mark the given (or all) pending commissions of a partner as paid out. @return int total paid, in cents */
    public function payout(ReferralPartner $partner, ?array $ids, ?string $reference): int
    {
        return DB::transaction(function () use ($partner, $ids, $reference) {
            $rows = $partner->commissions()->where('status', 'pending')
                ->when($ids, fn ($q) => $q->whereIn('id', $ids))
                ->lockForUpdate()->get();

            foreach ($rows as $c) {
                $c->update(['status' => 'paid', 'paid_at' => now(), 'paid_reference' => $reference]);
            }

            $total = (int) $rows->sum('commission_cents');
            Audit::record('referral.payout', "Paid {$partner->name} ".\App\Support\Money::format($total)." for {$rows->count()} payments".($reference ? " (ref {$reference})" : ''), $partner);

            return $total;
        });
    }
}
