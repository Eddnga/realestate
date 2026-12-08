<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\User;
use App\Services\ReferralService;
use App\Support\Audit;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Landlord sign-up: creates the user, their account (14-day trial) and the landlord membership. */
class RegisterController extends Controller
{
    /** ?ref=CODE from a partner's link is remembered for 60 days, so signing up later still counts. */
    public function show(Request $request, ReferralService $referrals): \Illuminate\Http\Response
    {
        $partner = $referrals->findActive($request->query('ref')) ?? $referrals->findActive($request->cookie('rd_ref'));
        $response = response()->view('auth.register', ['referral' => $partner]);

        return $partner ? $response->withCookie(cookie('rd_ref', $partner->code, 60 * 24 * 60)) : $response;
    }

    public function store(Request $request, ReferralService $referrals): RedirectResponse
    {
        $code = $request->input('referral_code') ?: $request->cookie('rd_ref');
        $partner = $referrals->findActive($code);

        if ($request->filled('referral_code') && ! $partner) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['referral_code' => "That referral code isn't valid. Check it, or leave it empty."]);
        }

        $request->merge(['phone' => Phone::normalize($request->input('phone')) ?? $request->input('phone')]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'business_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^254[17]\d{8}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'phone.regex' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.',
            'phone.unique' => 'This number already has an account. Log in instead.',
        ]);

        $user = DB::transaction(function () use ($data, $partner, $referrals) {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => ! empty($data['email']) ? strtolower($data['email']) : null,
                'password' => $data['password'],
            ]);

            $account = Account::create([
                'name' => $data['business_name'],
                'plan_id' => Plan::where('slug', 'starter')->value('id'),
                'status' => 'trial',
                'trial_ends_at' => now()->addDays(14),
                'sms_balance' => 50, // free credits to try reminders
            ]);

            Membership::create([
                'account_id' => $account->id,
                'user_id' => $user->id,
                'role' => Role::Landlord->value,
            ]);

            if ($partner) {
                $referrals->attach($account, $partner);
                Audit::record('referral.signup', "{$account->name} signed up with {$partner->name}'s code {$partner->code}", $account, accountId: Audit::PLATFORM, userId: $user->id);
            }

            return $user;
        });

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        cookie()->queue(cookie()->forget('rd_ref'));

        return redirect()->route('landlord.dashboard')
            ->with('status', 'Welcome! Your 14-day free trial has started.');
    }
}
