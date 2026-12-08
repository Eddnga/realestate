@extends('layouts.guest')
@section('title', 'Start your free trial · RentDesk')

@section('content')
    <h1 class="text-2xl font-extrabold">Start your free trial</h1>
    <p class="mt-1 text-sm text-slate-500">14 days free. No M-Pesa or card needed.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-3">
        @csrf
        @foreach ([
            ['name', 'Your name', 'text', 'name', 'Jane Muthoni'],
            ['business_name', 'Business or property name', 'text', 'organization', 'Muthoni Properties'],
            ['phone', 'Phone number', 'tel', 'tel', '0712 345 678'],
            ['email', 'Email (optional)', 'email', 'email', 'jane@example.com'],
        ] as [$field, $label, $type, $auto, $ph])
            <div>
                <label class="label" for="{{ $field }}">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $auto }}" placeholder="{{ $ph }}" class="field" value="{{ old($field) }}" @if ($field !== 'email') required @endif>
                @error($field)<p class="error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div>
            <label class="label" for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" class="field" required>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="field" required>
        </div>
        <button class="btn btn-dark w-full">Create account</button>
    </form>

    <p class="mt-6 text-center text-sm">Already registered? <a href="{{ route('login') }}" class="font-semibold underline">Log in</a></p>
@endsection
