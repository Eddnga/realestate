@extends('layouts.auth')
@section('title', 'Log in · RentDesk')

@php
    // SMS codes only make sense once Africa's Talking is set up (or locally, where codes go to the log).
    $smsLogin = (config('services.africastalking.api_key') && config('services.africastalking.username')) || app()->environment('local');
    $smsFirst = $errors->has('phone') || old('phone');
@endphp

@section('content')
<div x-data="{ sms: @js((bool) $smsFirst && $smsLogin), forgot: false }">
    <div class="text-center">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Sign in</h2>
        <p class="mt-1 text-sm text-slate-500">Welcome back to RentDesk</p>
    </div>

    {{-- Phone or email + password --}}
    <form method="POST" action="{{ route('login.password') }}" class="mt-8 flex flex-col gap-6" x-show="! sms">
        @csrf
        <x-auth.input name="login" label="Phone or email" autocomplete="username" placeholder="0712 345 678" required autofocus />
        <x-auth.input name="password" label="Password" :viewable="true" autocomplete="current-password" required />

        <div class="flex items-center justify-between text-sm">
            <label class="flex cursor-pointer items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-[var(--auth-blue)] focus:ring-[var(--auth-blue)]" @checked(old('remember'))>
                Remember me
            </label>
            <button type="button" class="font-medium text-[var(--auth-blue)] hover:underline" x-on:click="forgot = ! forgot">Forgot password?</button>
        </div>

        <p x-show="forgot" x-cloak x-transition class="-mt-2 rounded-lg bg-slate-50 px-3 py-2.5 text-xs leading-relaxed text-slate-600">
            <b>Caretakers and tenants:</b> ask your landlord to set a new password for you.
            <b>Landlords:</b> @if ($smsLogin) log in with an SMS code below, then change it under Profile. @else contact RentDesk support. @endif
        </p>

        <button type="submit" class="mt-1 w-full rounded-lg bg-[var(--auth-blue)] py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition hover:bg-[var(--auth-blue-dark)] focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200 active:scale-[.99]">
            Sign in
        </button>
    </form>

    {{-- SMS code --}}
    @if ($smsLogin)
        <form method="POST" action="{{ route('login.otp.send') }}" class="mt-8 flex flex-col gap-6" x-show="sms" x-cloak>
            @csrf
            <x-auth.input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" hint="We'll text you a 6-digit code." required />
            <button type="submit" class="w-full rounded-lg bg-[var(--auth-blue)] py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition hover:bg-[var(--auth-blue-dark)] active:scale-[.99]">Send me a code</button>
        </form>

        <button type="button" class="mt-5 w-full text-center text-sm text-slate-500 hover:text-slate-700" x-on:click="sms = ! sms"
            x-text="sms ? 'Use my password instead' : 'Log in with an SMS code instead'">Log in with an SMS code instead</button>
    @endif

    <p class="mt-7 text-center text-sm text-slate-500">
        Don't have an account? <a href="{{ route('register') }}" class="font-medium text-[var(--auth-blue)] hover:underline">Start a free trial</a>
    </p>
</div>
@endsection
