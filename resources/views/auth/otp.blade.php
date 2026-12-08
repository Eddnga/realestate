@extends('layouts.guest')
@section('title', 'Enter code · RentDesk')

@section('content')
    <h1 class="text-2xl font-extrabold">Enter your code</h1>
    <p class="mt-1 text-sm text-slate-500">Sent to {{ $phone }}. It expires in 5 minutes.</p>

    <form method="POST" action="{{ route('login.otp.verify') }}" class="mt-5 space-y-3">
        @csrf
        <label class="label" for="code">6-digit code</label>
        <input id="code" name="code" class="field text-center text-2xl tracking-[0.5em]" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required autofocus>
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button class="btn btn-dark w-full">Log in</button>
    </form>

    <a href="{{ route('login') }}" class="mt-4 block text-center text-sm underline">Use a different number or resend</a>
@endsection
