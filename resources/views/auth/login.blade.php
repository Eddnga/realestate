@extends('layouts.guest')
@section('title', 'Log in · RentDesk')

@php
    // SMS codes only make sense once Africa's Talking is set up (or locally, where codes go to the log).
    $smsLogin = (config('services.africastalking.api_key') && config('services.africastalking.username')) || app()->environment('local');
@endphp

@section('content')
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="xl">Log in to RentDesk</flux:heading>
        <flux:text>Use your phone number (or email) and password. Caretakers: use the password your landlord gave you.</flux:text>
    </div>

    <form method="POST" action="{{ route('login.password') }}" class="flex flex-col gap-4">
        @csrf
        <flux:input name="login" label="Phone or email" autocomplete="username" placeholder="0712 345 678" :value="old('login')" required />
        <flux:input name="password" label="Password" type="password" autocomplete="current-password" viewable required />
        <flux:checkbox name="remember" value="1" label="Keep me logged in" />
        <flux:button type="submit" variant="primary" class="w-full">Log in</flux:button>
    </form>

    @if ($smsLogin)
        <flux:separator text="or get a code by SMS" />

        <form method="POST" action="{{ route('login.otp.send') }}" class="flex flex-col gap-4">
            @csrf
            <flux:input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" :value="old('phone')" required />
            <flux:button type="submit" class="w-full">Send me a code</flux:button>
        </form>
    @else
        <flux:text class="text-center text-sm">Forgot your password? Ask your landlord to set a new one.</flux:text>
    @endif

    <flux:text class="text-center">New landlord? <flux:link :href="route('register')">Start a free trial</flux:link></flux:text>
@endsection
