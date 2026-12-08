<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

/**
 * Landlord accounts: trial → active (paid) → grace (7 days after expiry) → read-only.
 * Renewal is recorded by the platform admin until online payment is switched on.
 */
class SubscriptionService
{
    public const GRACE_DAYS = 7;

    public function __construct(private SmsSender $sms) {}

    /** Daily: move accounts along when their trial or paid period ends. @return int accounts changed */
    public function sweep(): int
    {
        $changed = 0;

        Account::whereIn('status', ['trial', 'active'])->get()->each(function (Account $a) use (&$changed) {
            $ends = $a->status === 'trial' ? $a->trial_ends_at : $a->renews_at;
            if ($ends && $ends->isPast()) {
                $what = $a->status === 'trial' ? 'free trial' : 'plan';
                $a->update(['status' => 'grace', 'grace_ends_at' => now()->addDays(self::GRACE_DAYS)]);
                $this->tellLandlords($a, "Your RentDesk {$what} has ended. You have ".self::GRACE_DAYS.' days to renew before the account becomes read-only. Tenants can still pay.');
                $changed++;
            } elseif ($ends && $ends->isSameDay(now()->addDays(3))) {
                $this->tellLandlords($a, 'Your RentDesk '.($a->status === 'trial' ? 'free trial' : 'plan').' ends in 3 days. Renew to keep adding tenants and sending SMS.');
            }
        });

        Account::where('status', 'grace')->where('grace_ends_at', '<=', now())->get()->each(function (Account $a) use (&$changed) {
            $a->update(['status' => 'read_only']);
            $changed++;
        });

        return $changed;
    }

    /** Admin records a payment for a plan: account becomes active for the number of months paid. */
    public function activate(Account $account, Plan $plan, int $months, ?int $amountCents = null, ?string $reference = null): Subscription
    {
        $start = $account->status === 'active' && $account->renews_at?->isFuture() ? $account->renews_at : now();
        $end = Carbon::parse($start)->addMonthsNoOverflow($months);

        $sub = Subscription::create([
            'account_id' => $account->id, 'plan_id' => $plan->id,
            'period_start' => $start, 'period_end' => $end,
            'amount_cents' => $amountCents ?? $plan->price_cents * $months,
            'status' => 'paid', 'mpesa_code' => $reference,
        ]);

        $account->update(['plan_id' => $plan->id, 'status' => 'active', 'renews_at' => $end, 'grace_ends_at' => null]);

        app(ReferralService::class)->commissionFor($sub); // partner's share, if this account was referred

        return $sub;
    }

    private function tellLandlords(Account $account, string $text): void
    {
        Membership::with('user')->where('account_id', $account->id)->where('role', Role::Landlord->value)->get()
            ->each(fn ($m) => $m->user->phone ? $this->sms->send($m->user->phone, $text, null, 'subscription') : null);
    }
}
