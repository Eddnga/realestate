@extends('layouts.app')
@section('title', 'Platform analytics · RentDesk')

@php
    use App\Support\Money;
    $labels = $series->pluck('label')->all();
    $col = fn ($k) => $series->pluck($k)->all();
    $tile = 'rounded-xl border border-zinc-200 p-4 dark:border-zinc-700';
    $card = 'rounded-xl border border-zinc-200 p-5 dark:border-zinc-700';
@endphp

@section('content')
<div class="flex flex-col gap-6" x-data="{ table: false }">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Platform analytics</flux:heading>
            <flux:text>RentDesk as a business: revenue, signups, trial conversion, churn and partner commissions.</flux:text>
        </div>
        <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
            @foreach ([6 => '6 months', 12 => '12 months', 24 => '2 years'] as $m => $l)
                <a href="{{ request()->fullUrlWithQuery(['months' => $m]) }}" class="rounded-md px-3 py-1.5 font-medium {{ $months === $m ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Monthly recurring revenue</div><div class="mt-1 text-2xl font-bold">{{ Money::format($kpis['mrr']) }}</div>
            <div class="mt-1 text-xs text-zinc-500">Paid periods running today, per month</div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Received this month</div><div class="mt-1 text-2xl font-bold">{{ Money::format($kpis['revenue_month']) }}</div>
            <div class="mt-1 text-xs text-zinc-500">@if ($kpis['revenue_change'] !== null)<span class="{{ $kpis['revenue_change'] >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ $kpis['revenue_change'] >= 0 ? '▲' : '▼' }} {{ abs($kpis['revenue_change']) }}%</span> vs last month @endif</div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Accounts</div><div class="mt-1 text-2xl font-bold">{{ $kpis['accounts'] }}</div>
            <div class="mt-1 text-xs text-zinc-500">{{ $kpis['active'] }} paying · {{ $kpis['trial'] }} on trial · {{ $kpis['lapsed'] }} lapsed</div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Units managed</div><div class="mt-1 text-2xl font-bold">{{ number_format($kpis['units']) }}</div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Trial → paid</div><div class="mt-1 text-2xl font-bold">{{ $kpis['conversion'] !== null ? $kpis['conversion'].'%' : '—' }}</div>
            <div class="mt-1 text-xs text-zinc-500">Accounts past their trial that ever paid</div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Churn</div><div class="mt-1 text-2xl font-bold">{{ $kpis['churn'] !== null ? $kpis['churn'].'%' : '—' }}</div>
            <div class="mt-1 text-xs text-zinc-500">Paid before, now lapsed or suspended</div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Owed to partners</div><div class="mt-1 text-2xl font-bold">{{ Money::format($kpis['commissions_owed']) }}</div>
            <div class="mt-1 text-xs"><flux:link :href="route('admin.partners')">Referral partners</flux:link></div></div>
        <div class="{{ $tile }}"><div class="text-sm text-zinc-500">Paying accounts by plan</div>
            @forelse ($byPlan as $p)<div class="mt-1 flex justify-between text-sm"><span>{{ $p['plan'] }}</span><b>{{ $p['accounts'] }}</b></div>@empty<div class="mt-1 text-sm text-zinc-500">None yet</div>@endforelse
        </div>
    </div>

    <div class="flex justify-end">
        <button type="button" class="text-sm underline" x-on:click="table = ! table" x-text="table ? 'Show charts' : 'Show the numbers as a table'">Show the numbers as a table</button>
    </div>

    <div class="grid gap-6 lg:grid-cols-2" x-show="! table">
        <div class="{{ $card }} lg:col-span-2">
            <flux:heading>Subscription revenue and partner commissions</flux:heading>
            <x-chart class="mt-3" :labels="$labels" format="money" :height="280"
                :series="[['name' => 'Revenue', 'data' => $col('revenue'), 'slot' => 1], ['name' => 'Partner commissions', 'data' => $col('commissions'), 'slot' => 2]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>New landlord signups</flux:heading>
            <x-chart class="mt-3" :labels="$labels" :series="[['name' => 'All signups', 'data' => $col('signups'), 'slot' => 1], ['name' => 'Through a partner', 'data' => $col('referred_signups'), 'slot' => 2]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Paying accounts</flux:heading>
            <x-chart class="mt-3" type="line" :labels="$labels" :series="[['name' => 'Paying', 'data' => $col('paying'), 'slot' => 1]]" />
        </div>
        <div class="{{ $card }} lg:col-span-2">
            <flux:heading>Units on RentDesk</flux:heading>
            <x-chart class="mt-3" type="line" :labels="$labels" :series="[['name' => 'Units', 'data' => $col('units'), 'slot' => 3]]" />
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700" x-show="table" x-cloak>
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-3 py-2">Month</th><th class="px-3 py-2 text-right">Revenue</th><th class="px-3 py-2 text-right">Commissions</th><th class="px-3 py-2 text-right">Signups</th><th class="px-3 py-2 text-right">Via partner</th><th class="px-3 py-2 text-right">Paying</th><th class="px-3 py-2 text-right">Units</th></tr>
            </thead>
            <tbody>
            @foreach ($series->reverse() as $r)
                <tr class="border-t border-zinc-200 dark:border-zinc-700">
                    <td class="px-3 py-2 font-medium">{{ $r['label'] }}</td><td class="px-3 py-2 text-right">{{ Money::format($r['revenue']) }}</td>
                    <td class="px-3 py-2 text-right">{{ Money::format($r['commissions']) }}</td><td class="px-3 py-2 text-right">{{ $r['signups'] }}</td>
                    <td class="px-3 py-2 text-right">{{ $r['referred_signups'] }}</td><td class="px-3 py-2 text-right">{{ $r['paying'] }}</td><td class="px-3 py-2 text-right">{{ number_format($r['units']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
