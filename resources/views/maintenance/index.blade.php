@extends('layouts.app')
@section('title', 'Repairs · RentDesk')

@php
    use App\Support\Money; use App\Enums\Role;
    $prio = ['high' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300', 'medium' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300', 'low' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200'];
    $tabs = ['active' => 'To do', 'approval' => 'Needs approval', 'resolved' => 'Waiting for tenant', 'done' => 'Closed'];
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ $role === Role::Tenant ? 'My repairs' : 'Repairs' }}</flux:heading>
            <flux:text>
                @if ($role === Role::Tenant) Report a problem and follow it until it's fixed.
                @else {{ $counts['active'] }} to do · {{ Money::format($spentThisMonth) }} spent this month
                @endif
            </flux:text>
        </div>
        <flux:modal.trigger name="report-problem"><flux:button icon="plus" variant="primary">Report a problem</flux:button></flux:modal.trigger>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
            @foreach ($tabs as $k => $l)
                <a href="{{ request()->fullUrlWithQuery(['tab' => $k, 'page' => null]) }}"
                   class="flex items-center gap-1.5 rounded-md px-3 py-1.5 font-medium {{ $tab === $k ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}">
                    {{ $l }}
                    @if ($counts[$k])<span class="rounded-full px-1.5 text-xs {{ $tab === $k ? 'bg-white/20 dark:bg-zinc-900/20' : 'bg-zinc-100 dark:bg-zinc-700' }}">{{ $counts[$k] }}</span>@endif
                </a>
            @endforeach
        </div>
        @if ($properties->count() > 1)
            <form method="GET" class="w-48">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <flux:select name="property" onchange="this.form.submit()">
                    <flux:select.option value="">All properties</flux:select.option>
                    @foreach ($properties as $p)
                        <flux:select.option :value="$p->id" :selected="$propertyFilter === $p->id">{{ $p->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </form>
        @endif
    </div>

    <div class="grid gap-3">
        @forelse ($requests as $r)
            <a href="{{ route('maintenance.show', $r->id) }}" class="flex flex-wrap items-center gap-4 rounded-xl border border-zinc-200 p-4 transition hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500">
                <flux:avatar size="sm" :name="$r->raiser->name" :initials="$r->raiser->initials()" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $r->title }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $prio[$r->priority] ?? $prio['low'] }}">{{ ucfirst($r->priority) }}</span>
                    </div>
                    <div class="mt-0.5 truncate text-sm text-zinc-500">
                        {{ $r->unit->code }} · {{ \App\Services\MaintenanceService::CATEGORIES[$r->category] ?? ucfirst($r->category) }} · {{ $r->raiser->name }} · {{ $r->created_at->diffForHumans() }}
                        @if ($r->assignee && $role !== Role::Caretaker) · {{ $r->assignee->name }} @endif
                    </div>
                </div>
                @if ($r->cost_cents)<span class="text-sm font-semibold whitespace-nowrap">{{ Money::format($r->cost_cents) }}</span>@endif
                <x-repair-status :status="$r->status" />
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
                <flux:icon.wrench-screwdriver class="mx-auto size-9 text-zinc-400" />
                <flux:text class="mt-2">Nothing here.</flux:text>
            </div>
        @endforelse
    </div>
    {{ $requests->links() }}
</div>
@include('modals.report-problem')
@endsection
