<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Support\Audit;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    /** Landlords (and caretakers who set a password): phone or email + password. */
    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $phone = Phone::normalize($data['login']);
        $field = $phone ? 'phone' : 'email';
        $value = $phone ?? strtolower(trim($data['login']));

        if (! Auth::attempt([$field => $value, 'password' => $data['password']], $request->boolean('remember'))) {
            if ($who = User::where($field, $value)->first()) {
                Audit::forUser($who, 'auth.login_failed', "Wrong password for {$who->name}");
            }

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'That phone/email and password don\'t match.']);
        }

        return $this->loggedIn($request);
    }

    /** Step 1 of phone login: send a code. Same reply whether or not the number exists. */
    public function sendOtp(Request $request, OtpService $otp): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string']]);
        $phone = Phone::normalize($request->input('phone'));

        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Enter a Kenyan mobile number, e.g. 0712 345 678.']);
        }

        if (User::where('phone', $phone)->exists()) {
            $otp->send($phone);
        }

        $request->session()->put('otp_phone', $phone);

        return redirect()->route('login.otp')
            ->with('status', 'If '.Phone::display($phone).' is registered, we\'ve sent it a 6-digit code.');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('otp_phone')) {
            return redirect()->route('login');
        }

        return view('auth.otp', ['phone' => Phone::display($request->session()->get('otp_phone'))]);
    }

    /** Step 2: check the code and sign in. */
    public function verifyOtp(Request $request, OtpService $otp): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $phone = $request->session()->get('otp_phone');
        $user = $phone ? User::where('phone', $phone)->first() : null;

        if (! $user || ! $otp->verify($phone, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Request a new one.']);
        }

        $request->session()->forget('otp_phone');
        Auth::login($user, remember: true);

        return $this->loggedIn($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function loggedIn(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget('membership_id');
        $request->user()->forceFill(['last_login_at' => now()])->save();
        Audit::forUser($request->user(), 'auth.login', "{$request->user()->name} logged in");

        return redirect()->intended(route('home'));
    }
}
