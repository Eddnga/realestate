@extends('layouts.app')
@section('title', 'Today · RentDesk')

@section('content')
    <h1 class="text-3xl font-extrabold">Hi {{ strtok(auth()->user()->name, ' ') }}</h1>
    <p class="mt-1 text-slate-500">You look after {{ $properties->count() }} {{ Str::plural('property', $properties->count()) }}. {{ $openRepairs }} open repair {{ Str::plural('request', $openRepairs) }}.</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        @forelse ($properties as $p)
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="font-bold">{{ $p->name }}</div>
                <div class="text-sm text-slate-500">{{ $p->location }} · {{ $p->units_count }} units</div>
            </div>
        @empty
            <p class="rounded-2xl bg-white p-6 text-center text-slate-500 ring-1 ring-slate-200">Your landlord hasn't assigned you a property yet.</p>
        @endforelse
    </div>
    <p class="mt-6 text-sm text-slate-500">Water readings, repairs and unpaid rent lists arrive in the next stages.</p>
@endsection
