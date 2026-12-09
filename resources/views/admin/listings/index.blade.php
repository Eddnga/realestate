@extends('layouts.app')
@section('title', 'Listings control · RentDesk')
@php use App\Support\Money; $tabUrl = fn ($t) => route('admin.listings', ['tab' => $t]); @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Listings control</flux:heading>
            <flux:text>Everything on <flux:link :href="route('houses.index')" target="_blank">RentDesk Houses</flux:link>: what shows, its quality, areas, reports from house hunters and setup visits.</flux:text>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-7">
        @foreach ([['Live listings', $kpis['live'], 'listings'], ['Waiting approval', $requiresApproval ? $kpis['pending'] : 'Off', 'listings'], ['Hidden by you', $kpis['hidden'], 'listings'],
                   ['Open reports', $kpis['reports'], 'reports'], ['Viewing requests (30 days)', $kpis['enquiries'], 'listings'], ['Open areas', $kpis['areas'], 'areas'], ['Visits to do', $kpis['visits'], 'visits']] as [$l, $v, $t])
            <a href="{{ $tabUrl($t) }}" class="rounded-xl border border-zinc-200 p-3 hover:border-zinc-300 dark:border-zinc-700">
                <div class="text-xs text-zinc-500">{{ $l }}</div><div class="mt-1 text-xl font-bold {{ $l === 'Open reports' && $v ? 'text-red-600' : '' }}">{{ $v }}</div>
            </a>
        @endforeach
    </div>

    @if ($unresponsive->isNotEmpty())
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-700/60 dark:bg-amber-900/20 dark:text-amber-200">
            <b>Not answering house hunters:</b>
            @foreach ($unresponsive as $r){{ $r->name }} ({{ $r->waiting }} waiting since {{ \Carbon\Carbon::parse($r->oldest)->diffForHumans() }})@if (! $loop->last), @endif @endforeach.
            Call them: unanswered requests make the whole site look unreliable.
        </div>
    @endif

    <div class="flex flex-wrap gap-1 border-b border-zinc-200 dark:border-zinc-700">
        @foreach (['listings' => 'Listings', 'areas' => 'Areas', 'reports' => 'Reports'.($kpis['reports'] ? ' ('.$kpis['reports'].')' : ''), 'visits' => 'Setup visits', 'settings' => 'Rules'] as $k => $l)
            <a href="{{ $tabUrl($k) }}" class="-mb-px border-b-2 px-4 py-2 text-sm font-semibold {{ $tab === $k ? 'border-zinc-900 text-zinc-900 dark:border-white dark:text-white' : 'border-transparent text-zinc-500 hover:text-zinc-800' }}">{{ $l }}</a>
        @endforeach
    </div>

    @include('admin.listings.tab-'.$tab)
</div>
@endsection
