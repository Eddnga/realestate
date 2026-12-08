<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\User;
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
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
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

        $user = DB::transaction(function () use ($data) {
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

            return $user;
        });

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('landlord.dashboard')
            ->with('status', 'Welcome! Your 14-day free trial has started.');
    }
}
