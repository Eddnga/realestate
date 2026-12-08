@extends('layouts.app')
@section('title', 'Payments & receipts · RentDesk')

@php use App\Support\Money; use App\Services\PaymentService; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Payments & receipts</flux:heading>
            <flux:text>Every payment you've made, with a receipt you can print or save as PDF.</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($leases as $l)
                <flux:button size="sm" icon="document-text" :href="route('reports.statement', $l->id)">Statement {{ $leases->count() > 1 ? $l->unit->code : '' }}</flux:button>
            @endforeach
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" class="mb-2">Payments</flux:heading>
            @forelse ($payments as $p)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2.5 text-sm first:border-t-0 dark:border-zinc-700">
                    <div>
                        <div class="font-semibold">{{ Money::format($p->amount_cents) }}</div>
                        <div class="text-xs text-zinc-500">{{ $p->paid_at->format('j M Y') }} · {{ PaymentService::label($p->method) }}{{ $p->mpesa_code ? ' · '.$p->mpesa_code : '' }} · {{ $p->lease->unit->code }}</div>
                    </div>
                    <flux:button size="sm" variant="ghost" icon="receipt-percent" :href="route('reports.receipt', $p->id)">Receipt</flux:button>
                </div>
            @empty
                <flux:text>No payments yet.</flux:text>
            @endforelse
        </div>

        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" class="mb-2">Invoices</flux:heading>
            @forelse ($invoices as $inv)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2.5 text-sm first:border-t-0 dark:border-zinc-700">
                    <div>
                        <div class="font-medium">{{ \Carbon\Carbon::createFromFormat('Y-m', $inv->period)->format('F Y') }} · {{ $inv->lease->unit->code }}</div>
                        <div class="text-xs text-zinc-500">{{ Money::format($inv->total_cents) }} · due {{ $inv->due_date->format('j M') }}</div>
                    </div>
                    @if ($inv->balance_cents)
                        <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-900/40 dark:text-red-300">Owe {{ Money::format($inv->balance_cents) }}</span>
                    @else
                        <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/40 dark:text-green-300">Paid</span>
                    @endif
                </div>
            @empty
                <flux:text>No invoices yet.</flux:text>
            @endforelse
        </div>
    </div>
</div>
@endsection
