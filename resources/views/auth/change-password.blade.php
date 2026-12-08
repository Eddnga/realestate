@extends('layouts.guest')
@section('title', 'Choose your password · RentDesk')

@section('content')
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="xl">Choose your own password</flux:heading>
        <flux:text>You logged in with a password someone else set. Pick a new one only you know.</flux:text>
    </div>

    <form method="POST" action="{{ route('password.change.update') }}" class="flex flex-col gap-4">
        @csrf @method('PUT')
        <flux:input name="password" label="New password" type="password" autocomplete="new-password" description="At least 8 characters." viewable required autofocus />
        <flux:input name="password_confirmation" label="Type it again" type="password" autocomplete="new-password" viewable required />
        <flux:button type="submit" variant="primary" class="w-full">Save and continue</flux:button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="text-center">
        @csrf
        <button type="submit" class="text-sm text-zinc-500 underline">Log out</button>
    </form>
@endsection
