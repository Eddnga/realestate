@extends('layouts.app')
@section('title', 'Reports · RentDesk')

@php
    use App\Support\Money;
    $max = max(1, $monthly->max('billed'));
    $ageMax = max(1, max($ageing));
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Reports</flux:heading>
            <flux:text>Rent collected, who owes and for how long, and how each property is doing.</flux:text>
        </div>
        <flux:dropdown align="end">
            <flux:button icon="arrow-down-tray" icon:trailing="chevron-down">Export to Excel (CSV)</flux:button>
            <flux:menu>
                <flux:menu.item :href="route('reports.export', 'rent-roll')">Rent roll (current tenants)</flux:menu.item>
                <flux:menu.item :href="route('reports.export', 'arrears')">Arrears (unpaid invoices)</flux:menu.item>
                <flux:menu.item :href="route('reports.export', 'payments')">Payments this month</flux:menu.item>
            </flux:menu>
        </flux:dropdown>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Collected this month</div><div class="mt-1 text-3xl font-bold">{{ $kpis['collection_rate'] }}%</div><div class="text-xs text-zinc-500">of what was billed</div></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Collected in {{ now()->year }}</div><div class="mt-1 text-3xl font-bold">{{ Money::format($kpis['year_collected']) }}</div></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Total arrears</div><div class="mt-1 text-3xl font-bold {{ $kpis['arrears'] ? 'text-red-600 dark:text-red-400' : '' }}">{{ Money::format($kpis['arrears']) }}</div></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Billed vs collected, last 12 months --}}
        <div class="rounded-xl border border-zinc-200 p-5 lg:col-span-2 dark:border-zinc-700">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">Rent billed and collected</flux:heading>
                <div class="flex gap-3 text-xs text-zinc-500">
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-zinc-300 dark:bg-zinc-600"></span>Billed</span>
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-accent"></span>Collected</span>
                </div>
            </div>
            <div class="flex h-52 items-end gap-2">
                @foreach ($monthly as $m)
                    <div class="group relative flex h-full flex-1 flex-col justify-end" title="{{ $m['label'] }}: billed {{ Money::format($m['billed']) }}, collected {{ Money::format($m['collected']) }}">
                        <div class="relative w-full rounded-t bg-zinc-200 dark:bg-zinc-700" style="height: {{ round($m['billed'] / $max * 100) }}%">
                            <div class="absolute inset-x-0 bottom-0 rounded-t bg-accent" style="height: {{ $m['billed'] ? round($m['collected'] / $m['billed'] * 100) : 0 }}%"></div>
                        </div>
                        <div class="mt-1 text-center text-[11px] text-zinc-500">{{ $m['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Arrears ageing --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" class="mb-4">How late the arrears are</flux:heading>
            <div class="flex flex-col gap-3">
                @foreach ($ageing as $label => $cents)
                    <div>
                        <div class="flex justify-between text-sm"><span>{{ $label }}</span><span class="font-semibold">{{ Money::format($cents) }}</span></div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div class="h-full rounded-full {{ str_contains($label, '90') || str_contains($label, '61') ? 'bg-red-600' : (str_contains($label, '31') ? 'bg-orange-500' : 'bg-amber-400') }}" style="width: {{ round($cents / $ageMax * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('reports.export', 'arrears') }}" class="mt-4 inline-block text-sm underline">Download the list</a>
        </div>
    </div>

    {{-- By property --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="px-4 pt-4"><flux:heading size="lg">By property · {{ now()->format('F') }}</flux:heading></div>
        <table class="mt-2 w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">Property</th><th class="px-4 py-3">Occupancy</th><th class="px-4 py-3 text-right">Billed</th><th class="px-4 py-3 text-right">Collected</th><th class="px-4 py-3 text-right">Owing</th><th class="px-4 py-3 text-right">Repairs {{ now()->year }}</th></tr>
            </thead>
            <tbody>
                @foreach ($properties as $p)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3 font-medium">{{ $p['name'] }}</td>
                        <td class="px-4 py-3" style="min-width: 140px"><div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full bg-sky-500" style="width: {{ $p['occupancy'] }}%"></div></div><span class="text-xs font-semibold">{{ $p['occupied'] }}/{{ $p['units'] }}</span></div></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($p['billed']) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($p['collected']) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {{ $p['owing'] ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ Money::format($p['owing']) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($p['repairs']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Rent roll --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center justify-between px-4 pt-4">
            <flux:heading size="lg">Rent roll</flux:heading>
            <a href="{{ route('reports.export', 'rent-roll') }}" class="text-sm underline">Download</a>
        </div>
        <table class="mt-2 w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">Unit</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Since</th><th class="px-4 py-3 text-right">Rent</th><th class="px-4 py-3 text-right">Deposit</th><th class="px-4 py-3 text-right">Balance</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody>
                @foreach ($roll as $r)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3 font-medium">{{ $r['unit'] }}</td>
                        <td class="px-4 py-3">{{ $r['type'] }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $r['tenant'] }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($r['since'])->format('M Y') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($r['rent']) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($r['deposit']) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {{ $r['balance'] ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ Money::format($r['balance']) }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('reports.statement', $r['lease_id']) }}" class="text-sm underline whitespace-nowrap">Statement</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
