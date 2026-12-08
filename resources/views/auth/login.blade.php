@extends('layouts.guest')
@section('title', 'Log in · RentDesk')

@section('content')
<div>
    <h1 class="text-2xl font-extrabold">Log in</h1>
    <p class="mt-1 text-sm text-slate-500">Tenants and caretakers: use your phone number. We'll SMS you a code.</p>

    <form method="POST" action="{{ route('login.otp.send') }}" class="mt-5 space-y-3">
        @csrf
        <label class="label" for="phone">Phone number</label>
        <input id="phone" name="phone" class="field" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" value="{{ old('phone') }}" required>
        @error('phone')<p class="error">{{ $message }}</p>@enderror
        <button class="btn btn-dark w-full">Send me a code</button>
    </form>

    <details class="mt-6 border-t border-slate-200 pt-4" @if ($errors->has('login')) open @endif>
        <summary class="cursor-pointer text-sm font-semibold">Landlord? Log in with password</summary>
        <form method="POST" action="{{ route('login.password') }}" class="mt-4 space-y-3">
            @csrf
            <div>
                <label class="label" for="login">Phone or email</label>
                <input id="login" name="login" class="field" value="{{ old('login') }}" autocomplete="username" required>
                @error('login')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input id="password" name="password" type="password" class="field" autocomplete="current-password" required>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <button class="btn btn-dark w-full">Log in</button>
        </form>
    </details>

    <p class="mt-6 text-center text-sm">New landlord? <a href="{{ route('register') }}" class="font-semibold underline">Start a free trial</a></p>
</div>
@endsection
