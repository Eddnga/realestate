<?php

namespace App\Services;

use App\Models\Account;
use App\Models\ReferralCommission;
use App\Models\Subscription;
use App\Models\Unit;
use Carbon\CarbonImmutable;

/** Platform-wide trends for the super admin: revenue, signups, conversion, churn, referrals. */
class PlatformAnalyticsService
{
    public function build(int $months = 12): array
    {
        $now = CarbonImmutable::now();
        $start = $now->startOfMonth()->subMonths($months - 1);
        $periods = collect(range(0, $months - 1))->map(fn ($i) => $start->addMonths($i));

        $accounts = Account::with('plan:id,name')->get(['id', 'name', 'plan_id', 'status', 'created_at', 'referral_partner_id']);
        $subs = Subscription::where('status', 'paid')->get(['account_id', 'plan_id', 'amount_cents', 'period_start', 'period_end', 'created_at']);
        $commissions = ReferralCommission::where('status', '!=', 'void')->where('created_at', '>=', $start)->get(['commission_cents', 'created_at']);
        $units = Unit::withoutGlobalScope('account')->get(['id', 'created_at']);
        $payingIds = $subs->pluck('account_id')->unique();

        $series = $periods->map(function (CarbonImmutable $m) use ($now, $accounts, $subs, $commissions, $units) {
            $key = $m->format('Y-m');
            $end = $m->endOfMonth()->min($now);
            // Paying at month end: a paid period covers that day
            $paying = $subs->filter(fn ($s) => $s->period_start <= $end && $s->period_end >= $end)->pluck('account_id')->unique()->count();

            return [
                'period' => $key,
                'label' => $m->format('M y'),
                'revenue' => (int) $subs->filter(fn ($s) => $s->created_at->format('Y-m') === $key)->sum('amount_cents'),
                'commissions' => (int) $commissions->filter(fn ($c) => $c->created_at->format('Y-m') === $key)->sum('commission_cents'),
                'signups' => $accounts->filter(fn ($a) => $a->created_at->format('Y-m') === $key)->count(),
                'referred_signups' => $accounts->filter(fn ($a) => $a->referral_partner_id && $a->created_at->format('Y-m') === $key)->count(),
                'paying' => $paying,
                'units' => $units->filter(fn ($u) => $u->created_at <= $end)->count(),
            ];
        })->values();

        $cur = $series->last();
        $prev = $series->count() > 1 ? $series[$series->count() - 2] : null;

        // Monthly recurring revenue: each active paid period spread over its months
        $mrr = (int) round($subs->filter(fn ($s) => $s->period_start <= $now && $s->period_end >= $now)
            ->sum(fn ($s) => $s->amount_cents / max(1, (int) round($s->period_start->diffInMonths($s->period_end)))));

        $byPlan = $accounts->where('status', 'active')->groupBy(fn ($a) => $a->plan?->name ?? 'No plan')
            ->map(fn ($g, $plan) => ['plan' => $plan, 'accounts' => $g->count()])->sortByDesc('accounts')->values();

        $lapsed = $accounts->whereIn('status', ['grace', 'read_only', 'suspended'])->count();
        $everPaid = $accounts->whereIn('id', $payingIds)->count();

        return [
            'series' => $series,
            'kpis' => [
                'mrr' => $mrr,
                'revenue_month' => $cur['revenue'],
                'revenue_change' => ($prev['revenue'] ?? 0) ? round(($cur['revenue'] - $prev['revenue']) / $prev['revenue'] * 100, 1) : null,
                'accounts' => $accounts->count(),
                'active' => $accounts->where('status', 'active')->count(),
                'trial' => $accounts->where('status', 'trial')->count(),
                'lapsed' => $lapsed,
                // Of accounts old enough to have finished the 14-day trial, how many ever paid
                'conversion' => ($old = $accounts->filter(fn ($a) => $a->created_at <= $now->subDays(14))->count())
                    ? round($accounts->filter(fn ($a) => $a->created_at <= $now->subDays(14))->whereIn('id', $payingIds)->count() / $old * 100, 1) : null,
                'churn' => $everPaid ? round($accounts->whereIn('id', $payingIds)->whereIn('status', ['grace', 'read_only', 'suspended'])->count() / $everPaid * 100, 1) : null,
                'units' => $units->count(),
                'commissions_owed' => (int) ReferralCommission::where('status', 'pending')->sum('commission_cents'),
            ],
            'byPlan' => $byPlan,
        ];
    }
}
