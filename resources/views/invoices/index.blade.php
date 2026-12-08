@extends('layouts.app')
@section('title', 'Invoices · RentDesk')

@php
    use App\Support\Money;
    $chip = [
        'paid' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'partial' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        'open' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
        'draft' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
        'void' => 'bg-zinc-100 text-zinc-500 line-through dark:bg-zinc-700 dark:text-zinc-300',
    ];
    $label = ['paid' => 'Paid', 'partial' => 'Part paid', 'open' => 'Unpaid', 'draft' => 'Waiting for water', 'void' => 'Void'];
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Invoices · {{ $periodLabel }}</flux:heading>
            <flux:text>Created automatically on each tenant's billing day. Water is added from the meter readings.</flux:text>
        </div>
        @if ($isCurrent)
            <form method="POST" action="{{ route('invoices.generate') }}">
                @csrf
                <flux:button type="submit" icon="document-plus" variant="primary">Generate this month's invoices now</flux:button>
            </form>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Billed</div><div class="mt-1 text-2xl font-bold">{{ Money::format($totals['billed']) }}</div></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Collected</div><div class="mt-1 text-2xl font-bold">{{ Money::format($totals['billed'] - $totals['outstanding']) }}</div></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Outstanding</div><div class="mt-1 text-2xl font-bold {{ $totals['outstanding'] ? 'text-red-600 dark:text-red-400' : '' }}">{{ Money::format($totals['outstanding']) }}</div>
            @if ($totals['drafts'])<div class="text-xs text-zinc-500">+ {{ $totals['drafts'] }} waiting for a water reading</div>@endif
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-center gap-3">
        <flux:input type="month" name="period" :value="$period" onchange="this.form.submit()" class="w-44" />
        <div class="w-48">
            <flux:select name="property" onchange="this.form.submit()">
                <flux:select.option value="">All properties</flux:select.option>
                @foreach ($properties as $p)
                    <flux:select.option :value="$p->id" :selected="$propertyFilter === $p->id">{{ $p->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
            @foreach (['all' => 'All', 'unpaid' => 'Unpaid', 'paid' => 'Paid', 'draft' => 'Waiting'] as $v => $l)
                <a href="{{ request()->fullUrlWithQuery(['status' => $v]) }}"
                   class="rounded-md px-3 py-1.5 font-medium {{ $status === $v ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}">{{ $l }}</a>
            @endforeach
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">House</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Due</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-right">Balance</th><th class="px-4 py-3">Status</th></tr>
            </thead>
            <tbody>
                @forelse ($invoices as $inv)
                    <tr class="cursor-pointer border-t border-zinc-200 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900/60" onclick="location.href='{{ route('invoices.show', $inv->id) }}'">
                        <td class="px-4 py-3 text-zinc-500"><a href="{{ route('invoices.show', $inv->id) }}">INV-{{ str_pad($inv->id, 5, '0', STR_PAD_LEFT) }}</a></td>
                        <td class="px-4 py-3 font-medium">{{ $inv->lease->unit->code }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $inv->lease->tenant->user->name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $inv->due_date->format('j M') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($inv->total_cents) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {{ $inv->balance_cents && ! in_array($inv->status, ['draft', 'void']) ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ Money::format($inv->balance_cents) }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {{ $chip[$inv->status] }}">{{ $label[$inv->status] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-500">No invoices for {{ $periodLabel }}{{ $isCurrent ? ' yet. Use "Generate now" or wait for each tenant\'s billing day.' : '.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
