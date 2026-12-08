@extends('layouts.guest')
@section('title', 'Log in · RentDesk')

@section('content')
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="xl">Log in to RentDesk</flux:heading>
        <flux:text>Tenants and caretakers: enter your phone number and we'll SMS you a code.</flux:text>
    </div>

    <form method="POST" action="{{ route('login.otp.send') }}" class="flex flex-col gap-4">
        @csrf
        <flux:input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" :value="old('phone')" required />
        <flux:button type="submit" variant="primary" class="w-full">Send me a code</flux:button>
    </form>

    <flux:separator text="or" />

    <form method="POST" action="{{ route('login.password') }}" class="flex flex-col gap-4">
        @csrf
        <flux:input name="login" label="Landlord: phone or email" autocomplete="username" :value="old('login')" required />
        <flux:input name="password" label="Password" type="password" autocomplete="current-password" viewable required />
        <flux:checkbox name="remember" value="1" label="Keep me logged in" />
        <flux:button type="submit" class="w-full">Log in with password</flux:button>
    </form>

    <flux:text class="text-center">New landlord? <flux:link :href="route('register')">Start a free trial</flux:link></flux:text>
@endsection
