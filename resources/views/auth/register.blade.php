@extends('layouts.auth')
@section('title', 'Start your free trial · RentDesk')

@section('headline')
    <h1 class="text-[40px] leading-[1.08] font-light tracking-tight sm:text-5xl lg:text-[64px]">
        <span class="rd-rise block font-normal" style="animation-delay:.05s">Your Rentals,</span>
        <span class="rd-rise block text-white/75" style="animation-delay:.15s">Running</span>
        <span class="rd-rise block text-white/55" style="animation-delay:.25s">Themselves</span>
    </h1>
    <ul class="rd-rise mt-8 hidden max-w-sm flex-col gap-3 text-sm text-white/85 md:flex" style="animation-delay:.45s">
        @foreach (['14 days free, no card or M-Pesa needed', 'Rent, water and garbage billed automatically', 'Empty houses listed for you, live'] as $point)
            <li class="flex items-center gap-3">
                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/30">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                </span>{{ $point }}
            </li>
        @endforeach
    </ul>
@endsection

@section('content')
    <div class="text-center">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Start your free trial</h2>
        <p class="mt-1 text-sm text-slate-500">14 days free. Set up in minutes.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-7 flex flex-col gap-5">
        @csrf
        <x-auth.input name="name" label="Your name" autocomplete="name" placeholder="Jane Muthoni" required autofocus />
        <x-auth.input name="business_name" label="Business or property name" autocomplete="organization" placeholder="Muthoni Properties" required />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-auth.input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" required />
            <x-auth.input name="email" label="Email (optional)" type="email" autocomplete="email" placeholder="jane@example.com" />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-auth.input name="password" label="Password" :viewable="true" autocomplete="new-password" required />
            <x-auth.input name="password_confirmation" label="Confirm password" :viewable="true" autocomplete="new-password" required />
        </div>
        <x-auth.input name="referral_code" label="Referral code (optional)" class="[&_input]:uppercase" :value="$referral?->code"
            :hint="$referral ? 'Referred by '.$referral->name : 'If someone introduced you to RentDesk.'" />
        <button type="submit" class="mt-1 w-full rounded-lg bg-[var(--auth-blue)] py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition hover:bg-[var(--auth-blue-dark)] active:scale-[.99]">Create account</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">Already registered? <a href="{{ route('login') }}" class="font-medium text-[var(--auth-blue)] hover:underline">Sign in</a></p>
@endsection
