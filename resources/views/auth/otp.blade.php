@extends('layouts.auth')
@section('title', 'Enter code · RentDesk')

@section('content')
    <div class="text-center">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Enter your code</h2>
        <p class="mt-1 text-sm text-slate-500">Sent to {{ $phone }}. It expires in 5 minutes.</p>
    </div>

    <form method="POST" action="{{ route('login.otp.verify') }}" class="mt-8 flex flex-col gap-6">
        @csrf
        <x-auth.input name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" class="[&_input]:text-center [&_input]:text-2xl [&_input]:tracking-[0.5em]" required autofocus />
        <button type="submit" class="w-full rounded-lg bg-[var(--auth-blue)] py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition hover:bg-[var(--auth-blue-dark)] active:scale-[.99]">Sign in</button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-medium text-[var(--auth-blue)] hover:underline">Use a different number or resend</a></p>
@endsection
