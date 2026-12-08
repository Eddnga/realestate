@extends('layouts.app')
@section('title', 'Audit log · RentDesk')

@php
    use App\Support\Money;
    $show = function ($field, $v) {
        if ($v === null || $v === '') return '—';
        if (str_ends_with($field, '_cents') && is_numeric($v)) return Money::format((int) $v);
        if (is_bool($v)) return $v ? 'yes' : 'no';
        return (string) $v;
    };
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Audit log</flux:heading>
        <flux:text>{{ $admin ? 'Everything that happened on RentDesk, across all accounts.' : 'Who did what, and when: logins, payments, changes to rent, tenants and settings. Entries can\'t be edited or deleted.' }}</flux:text>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3">
        <flux:select name="area" label="Area" class="w-48">
            <flux:select.option value="">Everything</flux:select.option>
            @foreach ($areas as $k => $l)
                @continue(! $admin && in_array($k, ['admin', 'referral']))
                <flux:select.option :value="$k" :selected="($filters['area'] ?? '') === $k">{{ $l }}</flux:select.option>
            @endforeach
        </flux:select>
        @if ($admin)
            <flux:select name="account" label="Account" class="w-56">
                <flux:select.option value="">All accounts</flux:select.option>
                <flux:select.option value="platform" :selected="($filters['account'] ?? '') === 'platform'">Platform only</flux:select.option>
                @foreach ($accounts as $a)<flux:select.option :value="$a->id" :selected="(string) ($filters['account'] ?? '') === (string) $a->id">{{ $a->name }}</flux:select.option>@endforeach
            </flux:select>
        @else
            <flux:select name="user" label="Person" class="w-48">
                <flux:select.option value="">Anyone</flux:select.option>
                @foreach ($people as $p)<flux:select.option :value="$p->id" :selected="(string) ($filters['user'] ?? '') === (string) $p->id">{{ $p->name }}</flux:select.option>@endforeach
            </flux:select>
        @endif
        <flux:input type="date" name="from" label="From" :value="$filters['from'] ?? ''" class="w-40" />
        <flux:input type="date" name="to" label="To" :value="$filters['to'] ?? ''" class="w-40" />
        <flux:input name="q" label="Search" icon="magnifying-glass" placeholder="e.g. SUN-A4" :value="$filters['q'] ?? ''" class="w-52" />
        <flux:button type="submit">Filter</flux:button>
        @if (array_filter($filters))<flux:link :href="url()->current()" class="text-sm">Clear</flux:link>@endif
    </form>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3">When</th><th class="px-4 py-3">Who</th>
                    @if ($admin)<th class="px-4 py-3">Account</th>@endif
                    <th class="px-4 py-3">What happened</th><th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr class="border-t border-zinc-200 align-top dark:border-zinc-700">
                    <td class="whitespace-nowrap px-4 py-3" title="{{ $log->created_at->format('j M Y H:i:s') }}">
                        {{ $log->created_at->format('j M, H:i') }}<div class="text-xs text-zinc-500">{{ $log->created_at->diffForHumans() }}</div>
                    </td>
                    <td class="px-4 py-3">{{ $log->user?->name ?? 'System' }}</td>
                    @if ($admin)<td class="px-4 py-3">{{ $log->account?->name ?? 'Platform' }}</td>@endif
                    <td class="px-4 py-3">
                        <div>{{ $log->description }}</div>
                        @if ($log->changes)
                            <details class="mt-1 text-xs text-zinc-500">
                                <summary class="cursor-pointer select-none">Show changes</summary>
                                <table class="mt-1">
                                    @foreach ($log->changes as $field => [$old, $new])
                                        <tr><td class="pr-3 font-medium">{{ str_replace(['_cents', '_'], ['', ' '], $field) }}</td><td class="pr-2 line-through">{{ $show($field, $old) }}</td><td>→ {{ $show($field, $new) }}</td></tr>
                                    @endforeach
                                </table>
                            </details>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-zinc-500">{{ $log->ip ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-500">Nothing logged yet{{ array_filter($filters) ? ' for these filters' : '' }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
