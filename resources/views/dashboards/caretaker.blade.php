@extends('layouts.app')
@section('title', 'Dashboard · RentDesk')

@php
    use App\Support\Money;
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $prio = ['high' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300', 'medium' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300', 'low' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200'];
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</flux:heading>
        <flux:text>Caretaker · {{ $properties->pluck('name')->join(', ') ?: 'no properties assigned yet' }}</flux:text>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as [$label, $value, $sub, $icon])
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between text-sm text-zinc-500"><span>{{ $label }}</span><flux:icon :name="$icon" variant="mini" class="text-zinc-400" /></div>
                <div class="mt-1 text-3xl font-bold whitespace-nowrap">{{ $value }}</div>
                <div class="mt-1 text-xs text-zinc-500">{{ $sub }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <div class="mb-2 flex items-center justify-between"><flux:heading size="lg">Repairs to handle</flux:heading><a href="{{ route('soon', 'maintenance') }}" class="text-sm underline">All repairs</a></div>
            @forelse ($repairs as $r)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                    <div>
                        <div class="font-medium">{{ $r->title }} · {{ $r->unit->code }}</div>
                        <div class="text-xs text-zinc-500">{{ ucfirst($r->category) }} · {{ str_replace('_', ' ', ucfirst($r->status)) }} · {{ $r->created_at->format('j M') }}</div>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $prio[$r->priority] ?? $prio['low'] }}">{{ ucfirst($r->priority) }}</span>
                </div>
            @empty
                <flux:text>No open repairs.</flux:text>
            @endforelse
        </div>

        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <div class="mb-2 flex items-center justify-between"><flux:heading size="lg">Water readings to record</flux:heading><a href="{{ route('soon', 'water') }}" class="text-sm underline">Record readings</a></div>
            @forelse ($missingReadings as $u)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                    <div class="font-medium">{{ $u->code }}</div>
                    <span class="text-xs text-zinc-500">Meter {{ $u->meter_no ?? '—' }}</span>
                </div>
            @empty
                <flux:text>All readings are done for this month.</flux:text>
            @endforelse
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="px-4 pt-4"><flux:heading size="lg">Unpaid rent this month</flux:heading></div>
        <table class="mt-2 w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">House</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3 text-right">Balance</th></tr>
            </thead>
            <tbody>
                @forelse ($unpaid as $inv)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3 font-medium">{{ $inv->lease->unit->code }}</td>
                        <td class="px-4 py-3">{{ $inv->lease->tenant->user->name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ \App\Support\Phone::display($inv->lease->tenant->user->phone) }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ Money::format($inv->balance_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-zinc-500">Everyone on your properties has paid.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
