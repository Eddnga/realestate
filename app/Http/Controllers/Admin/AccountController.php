<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Plan;
use App\Services\SubscriptionService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform admin: every landlord account; record renewals, extend trials, add SMS credits, suspend. */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $accounts = Account::with('plan', 'referralPartner:id,name,code')
            ->withCount(['properties', 'units', 'memberships'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(30)->withQueryString();

        return view('admin.accounts', [
            'accounts' => $accounts,
            'plans' => Plan::orderBy('price_cents')->get(),
            'partners' => \App\Models\ReferralPartner::orderBy('name')->get(['id', 'name', 'code', 'status']),
            'search' => $search,
            'totals' => [
                'accounts' => Account::count(),
                'active' => Account::where('status', 'active')->count(),
                'trial' => Account::where('status', 'trial')->count(),
                'lapsed' => Account::whereIn('status', ['grace', 'read_only'])->count(),
            ],
        ]);
    }

    public function update(Request $request, int $account, SubscriptionService $subs): RedirectResponse
    {
        $account = Account::findOrFail($account);

        $data = $request->validate([
            'action' => ['required', Rule::in(['renew', 'trial', 'credits', 'status'])],
            'plan_id' => ['required_if:action,renew', 'nullable', 'integer', 'exists:plans,id'],
            'months' => ['required_if:action,renew', 'nullable', 'integer', 'between:1,24'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:40'],
            'days' => ['required_if:action,trial', 'nullable', 'integer', 'between:1,90'],
            'credits' => ['required_if:action,credits', 'nullable', 'integer', 'between:-100000,100000'],
            'status' => ['required_if:action,status', 'nullable', Rule::in(['trial', 'active', 'grace', 'read_only', 'suspended'])],
        ]);

        $msg = match ($data['action']) {
            'renew' => (function () use ($subs, $account, $data) {
                $s = $subs->activate($account, Plan::findOrFail($data['plan_id']), (int) $data['months'],
                    isset($data['amount']) && $data['amount'] !== '' ? Money::toCents($data['amount']) : null, $data['reference'] ?? null);

                return "{$account->name} is active on {$s->plan->name} until ".$s->period_end->format('j M Y').'.';
            })(),
            'trial' => (function () use ($account, $data) {
                $from = $account->trial_ends_at?->isFuture() ? $account->trial_ends_at : now();
                $account->update(['status' => 'trial', 'trial_ends_at' => $from->copy()->addDays((int) $data['days']), 'grace_ends_at' => null]);

                return "Trial extended to ".$account->trial_ends_at->format('j M Y').'.';
            })(),
            'credits' => (function () use ($account, $data) {
                $account->update(['sms_balance' => max(0, $account->sms_balance + (int) $data['credits'])]);

                return "{$account->name} now has ".number_format($account->sms_balance).' SMS credits.';
            })(),
            'status' => (function () use ($account, $data) {
                $account->update(['status' => $data['status']]);

                return "{$account->name} is now ".str_replace('_', ' ', $data['status']).'.';
            })(),
        };

        Audit::record('admin.account_'.$data['action'], 'Platform admin: '.$msg, $account);

        return back()->with('status', $msg);
    }
}
