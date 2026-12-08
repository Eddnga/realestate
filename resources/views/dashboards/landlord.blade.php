@extends('layouts.app')
@section('title', 'Overview · RentDesk')

@php use App\Support\Money; $collected = $expected - $outstanding; $pct = $expected ? round($collected / $expected * 100) : 0; @endphp

@section('content')
    <h1 class="text-3xl font-extrabold">{{ now()->format('F') }} rent: {{ $pct }}% collected</h1>
    <p class="mt-1 text-slate-500">{{ $properties->count() }} properties · {{ $unitCount }} units · {{ $occupied }} occupied</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl bg-brand p-5">
            <div class="text-sm font-semibold">Collected this month</div>
            <div class="mt-1 text-3xl font-extrabold">{{ Money::format($collected) }}</div>
            <div class="text-sm">of {{ Money::format($expected) }} expected</div>
            <div class="mt-3 h-2.5 rounded-full bg-black/10"><div class="h-full rounded-full bg-ink" style="width: {{ $pct }}%"></div></div>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="text-sm font-semibold text-slate-500">Outstanding</div>
            <div class="mt-1 text-3xl font-extrabold">{{ Money::format($outstanding) }}</div>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="text-sm font-semibold text-slate-500">Occupancy</div>
            <div class="mt-1 text-3xl font-extrabold">{{ $occupied }} / {{ $unitCount }}</div>
        </div>
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="text-sm font-semibold text-slate-500">Needs you</div>
            <div class="mt-1 text-3xl font-extrabold">{{ $unmatched + $openRepairs }}</div>
            <div class="text-sm text-slate-500">{{ $unmatched }} unmatched payments · {{ $openRepairs }} open repairs</div>
        </div>
    </div>

    <div class="mt-6 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="font-bold">Properties</h2>
        @forelse ($properties as $p)
            <div class="flex items-center justify-between border-t border-slate-100 py-3 first:border-0">
                <div><span class="font-semibold">{{ $p->name }}</span> <span class="text-slate-500">· {{ $p->location }}</span></div>
                <span class="text-sm text-slate-500">{{ $p->units_count }} units</span>
            </div>
        @empty
            <p class="py-6 text-center text-slate-500">No properties yet. Adding properties and units comes in stage 2.</p>
        @endforelse
    </div>
@endsection
