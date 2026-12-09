@extends('layouts.auth')
@section('title', 'Choose your password · RentDesk')

@section('content')
    <div class="text-center">
        <h2 class="text-xl font-semibold tracking-tight text-slate-900">Choose your own password</h2>
        <p class="mt-1 text-sm text-slate-500">You signed in with a password someone else set. Pick a new one only you know.</p>
    </div>

    <form method="POST" action="{{ route('password.change.update') }}" class="mt-8 flex flex-col gap-6">
        @csrf @method('PUT')
        <x-auth.input name="password" label="New password" :viewable="true" autocomplete="new-password" hint="At least 8 characters." required autofocus />
        <x-auth.input name="password_confirmation" label="Type it again" :viewable="true" autocomplete="new-password" required />
        <button type="submit" class="w-full rounded-lg bg-[var(--auth-blue)] py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition hover:bg-[var(--auth-blue-dark)] active:scale-[.99]">Save and continue</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-5 text-center">
        @csrf
        <button type="submit" class="text-sm text-slate-500 underline hover:text-slate-700">Log out</button>
    </form>
@endsection
