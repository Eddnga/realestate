<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ReferralCommission;
use App\Models\ReferralPartner;
use App\Services\ReferralService;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform admin: referral partners who sell RentDesk, their rev share, and payouts. */
class PartnerController extends Controller
{
    public function index(): View
    {
        $partners = ReferralPartner::withCount('accounts')
            ->withSum(['commissions as earned_cents' => fn ($q) => $q->where('status', '!=', 'void')], 'commission_cents')
            ->withSum(['commissions as owed_cents' => fn ($q) => $q->where('status', 'pending')], 'commission_cents')
            ->orderBy('name')->get();

        return view('admin.partners.index', [
            'partners' => $partners,
            'totals' => [
                'partners' => $partners->where('status', 'active')->count(),
                'accounts' => Account::whereNotNull('referral_partner_id')->count(),
                'owed' => (int) ReferralCommission::where('status', 'pending')->sum('commission_cents'),
                'paid' => (int) ReferralCommission::where('status', 'paid')->sum('commission_cents'),
            ],
        ]);
    }

    public function show(int $partner): View
    {
        $partner = ReferralPartner::findOrFail($partner);

        return view('admin.partners.show', [
            'partner' => $partner,
            'accounts' => $partner->accounts()->with('plan')->latest('referred_at')->get(),
            'commissions' => $partner->commissions()->with('account:id,name', 'subscription')->latest('id')->paginate(50),
            'owed' => (int) $partner->commissions()->where('status', 'pending')->sum('commission_cents'),
            'paid' => (int) $partner->commissions()->where('status', 'paid')->sum('commission_cents'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $partner = ReferralPartner::create($this->validated($request));

        return redirect()->route('admin.partners.show', $partner->id)
            ->with('status', "{$partner->name} added. Their link: {$partner->link()}");
    }

    public function update(Request $request, int $partner): RedirectResponse
    {
        $partner = ReferralPartner::findOrFail($partner);
        $partner->update($this->validated($request, $partner));

        return back()->with('status', "Saved {$partner->name}. New rates apply to payments from now on.");
    }

    public function payout(Request $request, int $partner, ReferralService $referrals): RedirectResponse
    {
        $partner = ReferralPartner::findOrFail($partner);
        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:60'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ]);

        $total = $referrals->payout($partner, $data['ids'] ?? null, $data['reference'] ?? null);

        return back()->with('status', $total ? 'Marked '.Money::format($total).' as paid to '.$partner->name.'.' : 'Nothing owed to pay out.');
    }

    public function voidCommission(int $commission): RedirectResponse
    {
        $c = ReferralCommission::where('status', 'pending')->findOrFail($commission);
        $c->update(['status' => 'void']);

        return back()->with('status', 'Commission of '.Money::format($c->commission_cents).' cancelled.');
    }

    /** Link an account to a partner (or remove the link). Past commissions stay as they are. */
    public function assign(Request $request, int $account, ReferralService $referrals): RedirectResponse
    {
        $account = Account::findOrFail($account);
        $data = $request->validate(['referral_partner_id' => ['nullable', 'integer', 'exists:referral_partners,id']]);
        $partner = isset($data['referral_partner_id']) ? ReferralPartner::find($data['referral_partner_id']) : null;

        $referrals->attach($account, $partner);
        Audit::record('referral.assigned', $partner ? "Linked {$account->name} to partner {$partner->name}" : "Removed the partner from {$account->name}",
            $account, accountId: Audit::PLATFORM);

        return back()->with('status', $partner ? "{$account->name} now earns {$partner->name} {$partner->ratePercent()}." : "{$account->name} has no partner now.");
    }

    private function validated(Request $request, ?ReferralPartner $partner = null): array
    {
        $request->merge([
            'phone' => $request->filled('phone') ? (Phone::normalize($request->input('phone')) ?? $request->input('phone')) : null,
            'code' => $request->filled('code') ? strtoupper(trim($request->input('code'))) : null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'regex:/^254[17]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'code' => ['nullable', 'alpha_num', 'between:3,20', Rule::unique('referral_partners', 'code')->ignore($partner?->id)],
            'rate' => ['required', 'numeric', 'between:0,100'],
            'duration_months' => ['nullable', 'integer', 'between:1,120'],
            'status' => ['nullable', Rule::in(['active', 'paused'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['phone.regex' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.']);

        $data['rate_bps'] = (int) round($data['rate'] * 100);
        unset($data['rate']);
        $data['status'] ??= $partner?->status ?? 'active';
        if ($partner && ! $data['code']) {
            unset($data['code']); // keep the existing code (it's printed on their flyers)
        }

        return $data;
    }
}
