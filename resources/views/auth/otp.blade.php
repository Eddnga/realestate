@extends('layouts.guest')
@section('title', 'Enter code · RentDesk')

@section('content')
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="xl">Enter your code</flux:heading>
        <flux:text>Sent to {{ $phone }}. It expires in 5 minutes.</flux:text>
    </div>

    <form method="POST" action="{{ route('login.otp.verify') }}" class="flex flex-col gap-4">
        @csrf
        <flux:input name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" class="text-center tracking-[0.5em]" required autofocus />
        <flux:button type="submit" variant="primary" class="w-full">Log in</flux:button>
    </form>

    <flux:text class="text-center"><flux:link :href="route('login')">Use a different number or resend</flux:link></flux:text>
@endsection
