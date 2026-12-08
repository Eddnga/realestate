@extends('layouts.app')
@section('title', 'Dashboard · RentDesk')

@php
    use App\Support\Money;
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $dot = ['red' => 'bg-red-500', 'amber' => 'bg-amber-500', 'blue' => 'bg-sky-500', 'green' => 'bg-green-600', 'zinc' => 'bg-zinc-400'];
    $bar = fn (int $p) => $p >= 90 ? 'bg-green-600' : ($p >= 60 ? 'bg-amber-500' : 'bg-red-600');
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</flux:heading>
            <flux:text>{{ now()->format('F Y') }} · {{ $pct }}% of rent collected</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('soon', 'payments')" icon="banknotes">Payments</flux:button>
            <flux:button :href="route('soon', 'units')" icon="plus" variant="primary">Add tenant</flux:button>
        </div>
    </div>

    {{-- Headline numbers --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as [$label, $value, $sub, $icon, $progress])
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between text-sm text-zinc-500">
                    <span>{{ $label }}</span>
                    <flux:icon :name="$icon" variant="mini" class="text-zinc-400" />
                </div>
                <div class="mt-1 text-3xl font-bold whitespace-nowrap">{{ $value }}</div>
                <div class="mt-1 text-xs text-zinc-500">{{ $sub }}</div>
                @if ($progress !== null)
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                        <div class="h-full rounded-full bg-accent" style="width: {{ $progress }}%"></div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Needs your attention --}}
    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" class="mb-2">Needs your attention</flux:heading>
        @forelse ($attention as [$label, $url, $tone])
            <a href="{{ $url }}" class="flex min-h-11 items-center gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 hover:text-green-700 dark:border-zinc-700 dark:hover:text-green-400">
                <span class="size-2.5 shrink-0 rounded-full {{ $dot[$tone] }}"></span>
                <span class="flex-1 font-medium">{{ $label }}</span>
                <span aria-hidden="true">→</span>
            </a>
        @empty
            <flux:text>Nothing is waiting on you right now.</flux:text>
        @endforelse
    </div>

    {{-- Properties --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center justify-between px-4 pt-4">
            <flux:heading size="lg">Properties</flux:heading>
            <a href="{{ route('soon', 'properties') }}" class="text-sm underline">All properties</a>
        </div>
        <table class="mt-2 w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3">Property</th>
                    <th class="px-4 py-3">Occupancy</th>
                    <th class="px-4 py-3">Rent collected</th>
                    <th class="px-4 py-3 text-right">Expected</th>
                    <th class="px-4 py-3 text-right">Outstanding</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $p)
                    @php $occ = $p['units'] ? (int) round($p['occupied'] / $p['units'] * 100) : 0; @endphp
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3"><div class="font-medium">{{ $p['name'] }}</div><div class="text-xs text-zinc-500">{{ $p['location'] }}</div></td>
                        <td class="px-4 py-3" style="min-width: 150px">
                            <div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full bg-sky-500" style="width: {{ $occ }}%"></div></div><span class="w-12 text-right text-xs font-semibold">{{ $p['occupied'] }}/{{ $p['units'] }}</span></div>
                        </td>
                        <td class="px-4 py-3" style="min-width: 150px">
                            <div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full {{ $bar($p['pct']) }}" style="width: {{ $p['pct'] }}%"></div></div><span class="w-10 text-right text-xs font-semibold">{{ $p['pct'] }}%</span></div>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($p['expected']) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {{ $p['outstanding'] ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ Money::format($p['outstanding']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-zinc-500">No properties yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Who owes --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <div class="mb-2 flex items-center justify-between"><flux:heading size="lg">Who owes this month</flux:heading><a href="{{ route('soon', 'invoices') }}" class="text-sm underline">All invoices</a></div>
            @forelse ($owing as $inv)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                    <div>
                        <div class="font-medium">{{ $inv->lease->tenant->user->name }} · {{ $inv->lease->unit->code }}</div>
                        <div class="text-xs text-zinc-500">Paid {{ Money::format($inv->total_cents - $inv->balance_cents) }} of {{ Money::format($inv->total_cents) }} · due {{ $inv->due_date->format('j M') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $inv->status === 'partial' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' }}">{{ $inv->status === 'partial' ? 'Partial' : 'Unpaid' }}</span>
                        <span class="font-semibold whitespace-nowrap">{{ Money::format($inv->balance_cents) }}</span>
                    </div>
                </div>
            @empty
                <flux:text>Everyone has paid this month.</flux:text>
            @endforelse
        </div>

        {{-- Recent payments --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <div class="mb-2 flex items-center justify-between"><flux:heading size="lg">Recent payments</flux:heading><a href="{{ route('soon', 'payments') }}" class="text-sm underline">All payments</a></div>
            @forelse ($recentPayments as $pay)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                    <div class="flex items-center gap-3">
                        <span class="flex size-8 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300"><flux:icon.arrow-down-left variant="micro" /></span>
                        <div>
                            <div class="font-medium">{{ $pay->lease?->tenant->user->name ?? 'Unknown' }} · {{ $pay->lease?->unit->code }}</div>
                            <div class="text-xs text-zinc-500">{{ ['stk' => 'M-Pesa STK', 'paybill' => 'M-Pesa Paybill', 'qr_stk' => 'QR · M-Pesa', 'cash' => 'Cash', 'bank' => 'Bank'][$pay->method] ?? $pay->method }}{{ $pay->mpesa_code ? ' · '.$pay->mpesa_code : '' }} · {{ $pay->paid_at->format('j M') }}</div>
                        </div>
                    </div>
                    <span class="font-semibold whitespace-nowrap text-green-700 dark:text-green-400">+{{ Money::format($pay->amount_cents) }}</span>
                </div>
            @empty
                <flux:text>No payments yet this month.</flux:text>
            @endforelse
        </div>
    </div>
</div>
@endsection
