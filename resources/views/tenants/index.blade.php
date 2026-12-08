@extends('layouts.app')
@section('title', 'Tenants · RentDesk')

@php use App\Support\Money; use App\Support\Phone; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Tenants</flux:heading>
            <flux:text>{{ $leases->total() }} {{ $status === 'past' ? 'past' : ($status === 'all' ? '' : 'current') }} {{ Str::plural('tenant', $leases->total()) }}</flux:text>
        </div>
        @if ($canAdd)
            <flux:modal.trigger name="move-in"><flux:button icon="user-plus" variant="primary">Move in tenant</flux:button></flux:modal.trigger>
        @endif
    </div>

    {{-- Filters --}}
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <flux:input name="q" icon="magnifying-glass" placeholder="Name, phone or unit (e.g. SUN-A4)" :value="$search" />
        </div>
        <div class="w-48">
            <flux:select name="property" onchange="this.form.submit()">
                <flux:select.option value="">All properties</flux:select.option>
                @foreach ($properties as $p)
                    <flux:select.option :value="$p->id" :selected="$propertyFilter === $p->id">{{ $p->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
            @foreach (['current' => 'Current', 'past' => 'Moved out', 'all' => 'All'] as $v => $l)
                <a href="{{ request()->fullUrlWithQuery(['status' => $v, 'page' => null]) }}"
                   class="rounded-md px-3 py-1.5 font-medium {{ $status === $v ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}">{{ $l }}</a>
            @endforeach
        </div>
        <flux:button type="submit" variant="ghost" size="sm">Search</flux:button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3">Tenant</th>
                    <th class="px-4 py-3">Unit</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Since</th>
                    <th class="px-4 py-3 text-right">Rent</th>
                    <th class="px-4 py-3 text-right">Balance</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leases as $lease)
                    @php $u = $lease->tenant->user; $bal = (int) ($balances[$lease->id] ?? 0); @endphp
                    <tr class="cursor-pointer border-t border-zinc-200 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900/60" onclick="location.href='{{ route('tenants.show', $lease->tenant_id) }}'">
                        <td class="px-4 py-3">
                            <a href="{{ route('tenants.show', $lease->tenant_id) }}" class="flex items-center gap-2 font-medium">
                                <flux:avatar size="sm" :name="$u->name" :initials="$u->initials()" />
                                <span class="whitespace-nowrap">{{ $u->name }}</span>
                            </a>
                        </td>
                        <td class="px-4 py-3"><div class="font-medium">{{ $lease->unit->code }}</div><div class="text-xs text-zinc-500">{{ $lease->unit->property->name }}</div></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ Phone::display($u->phone) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $lease->start_date->format('j M Y') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($lease->rent_cents) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {{ $bal ? 'font-semibold text-red-600 dark:text-red-400' : 'text-zinc-500' }}">{{ Money::format($bal) }}</td>
                        <td class="px-4 py-3">
                            @if ($lease->status === 'ended')
                                <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200">Moved out {{ $lease->end_date?->format('M Y') }}</span>
                            @elseif ($bal)
                                <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-300">Owing</span>
                            @else
                                <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/40 dark:text-green-300">Paid up</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center">
                        <flux:text>{{ $search ? 'No tenant matches "'.$search.'".' : 'No tenants here yet.' }}</flux:text>
                        @if ($canAdd && ! $search)
                            <flux:modal.trigger name="move-in"><flux:button icon="user-plus" variant="primary" class="mt-3">Move in tenant</flux:button></flux:modal.trigger>
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $leases->links() }}
</div>
@if ($canAdd)
    @include('modals.move-in')
@endif
@endsection
