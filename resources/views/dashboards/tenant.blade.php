@extends('layouts.app')
@section('title', 'My rent · RentDesk')

@php use App\Support\Money; @endphp

@section('content')
    <h1 class="text-3xl font-extrabold">Hi {{ strtok(auth()->user()->name, ' ') }}</h1>

    @if ($lease)
        <p class="mt-1 text-slate-500">{{ $lease->unit->property->name }}, house {{ $lease->unit->label }}</p>
        <div class="mt-5 max-w-md rounded-2xl {{ $balance ? 'bg-brand' : 'bg-white ring-1 ring-slate-200' }} p-6">
            <div class="text-sm font-bold">{{ $balance ? 'Amount due' : 'You are fully paid' }}</div>
            <div class="mt-1 text-4xl font-extrabold">{{ Money::format($balance) }}</div>
            @if ($balance && $account?->paybill_display)
                <p class="mt-3 text-sm">Pay by M-Pesa: Paybill <b>{{ $account->paybill_display }}</b>, account <b>{{ $lease->unit->code }}</b></p>
            @endif
        </div>
    @else
        <p class="mt-4 rounded-2xl bg-white p-6 text-slate-500 ring-1 ring-slate-200">No active lease found. Contact your landlord.</p>
    @endif
@endsection
