@extends('layouts.guest')
@section('title', 'Start your free trial · RentDesk')

@section('content')
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="xl">Start your free trial</flux:heading>
        <flux:text>14 days free. No M-Pesa or card needed.</flux:text>
    </div>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf
        <flux:input name="name" label="Your name" autocomplete="name" placeholder="Jane Muthoni" :value="old('name')" required />
        <flux:input name="business_name" label="Business or property name" autocomplete="organization" placeholder="Muthoni Properties" :value="old('business_name')" required />
        <flux:input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" :value="old('phone')" required />
        <flux:input name="email" label="Email (optional)" type="email" autocomplete="email" placeholder="jane@example.com" :value="old('email')" />
        <flux:input name="password" label="Password" type="password" autocomplete="new-password" viewable required />
        <flux:input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" viewable required />
        <flux:input name="referral_code" label="Referral code (optional)" class="uppercase" :value="old('referral_code', $referral?->code)"
            :description="$referral ? 'Referred by '.$referral->name : 'If someone introduced you to RentDesk.'" />
        <flux:button type="submit" variant="primary" class="w-full">Create account</flux:button>
    </form>

    <flux:text class="text-center">Already registered? <flux:link :href="route('login')">Log in</flux:link></flux:text>
@endsection
