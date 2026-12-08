@extends('layouts.app')
@section('title', 'Profile · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Your profile</flux:heading>
        <flux:text>You log in with {{ \App\Support\Phone::display($user->phone) }}. To change your phone number, ask your landlord or RentDesk support.</flux:text>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf @method('PUT')
        <flux:input name="name" label="Name" :value="old('name', $user->name)" required />
        <flux:input name="email" type="email" label="Email (optional)" :value="old('email', $user->email)" />
        <div class="flex justify-end"><flux:button type="submit" variant="primary">Save</flux:button></div>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf @method('PUT')
        <div>
            <flux:heading>{{ $user->password ? 'Change password' : 'Set a password' }}</flux:heading>
            <flux:text class="text-sm">{{ $user->password ? 'You can also always log in with an SMS code.' : 'Optional. Lets you log in with your phone and a password instead of an SMS code.' }}</flux:text>
        </div>
        @if ($user->password)
            <flux:input name="current_password" type="password" label="Current password" autocomplete="current-password" viewable required />
        @endif
        <flux:input name="password" type="password" label="New password" autocomplete="new-password" viewable required />
        <flux:input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" viewable required />
        <div class="flex justify-end"><flux:button type="submit" variant="primary">{{ $user->password ? 'Change password' : 'Set password' }}</flux:button></div>
    </form>
</div>
@endsection
