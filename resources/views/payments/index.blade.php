@extends('layouts.app')
@section('title', 'Payments · RentDesk')

@php use App\Support\Money; use App\Services\PaymentService; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Payments · {{ \Carbon\Carbon::createFromFormat('Y-m', $period)->format('F Y') }}</flux:heading>
            <flux:text>Record M-Pesa, cash and bank payments. Each one goes onto the tenant's oldest unpaid invoice and they get an SMS receipt.</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="GET"><flux:input type="month" name="period" :value="$period" onchange="this.form.submit()" class="w-44" /></form>
            <flux:button :href="route('reports.export', ['report' => 'payments', 'month' => $period])" icon="arrow-down-tray">CSV</flux:button>
            <flux:modal.trigger name="record-payment"><flux:button icon="plus" variant="primary">Record payment</flux:button></flux:modal.trigger>
        </div>
    </div>

    {{-- Caretakers' cash waiting for approval --}}
    @if ($pending->isNotEmpty())
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 dark:border-amber-700/60 dark:bg-amber-900/10">
            <flux:heading size="lg" class="mb-2">Waiting for your approval</flux:heading>
            @foreach ($pending as $p)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-amber-200 py-2.5 text-sm first:border-t-0 dark:border-amber-800/50">
                    <div>
                        <div class="font-medium">{{ Money::format($p->amount_cents) }} {{ strtolower(PaymentService::label($p->method)) }} from {{ $p->lease->tenant->user->name }} · {{ $p->lease->unit->code }}</div>
                        <div class="text-xs text-zinc-500">{{ $p->paid_at->format('j M') }}{{ $p->note ? ' · '.$p->note : '' }}{{ $p->account_ref ? ' · ref '.$p->account_ref : '' }}</div>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('payments.reject', $p->id) }}">@csrf<flux:button size="sm" type="submit" variant="ghost">Reject</flux:button></form>
                        <form method="POST" action="{{ route('payments.approve', $p->id) }}">@csrf<flux:button size="sm" type="submit" variant="primary">Approve</flux:button></form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Received</div><div class="mt-1 text-2xl font-bold">{{ Money::format($total) }}</div></div>
        @foreach ($byMethod as $method => $sum)
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">{{ $method }}</div><div class="mt-1 text-2xl font-bold">{{ Money::format($sum) }}</div></div>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">House</th><th class="px-4 py-3">Method</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody>
                @forelse ($payments as $p)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700 {{ $p->status === 'rejected' ? 'opacity-50' : '' }}">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $p->paid_at->format('j M') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">@if ($p->lease)<a href="{{ route('tenants.show', $p->lease->tenant_id) }}" class="hover:underline">{{ $p->lease->tenant->user->name }}</a>@else — @endif</td>
                        <td class="px-4 py-3">{{ $p->lease?->unit->code }}</td>
                        <td class="px-4 py-3">{{ PaymentService::label($p->method) }}</td>
                        <td class="px-4 py-3 text-zinc-500">{{ $p->mpesa_code ?? $p->account_ref }}{{ $p->status === 'rejected' ? ' · rejected' : '' }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap {{ $p->status === 'rejected' ? 'line-through' : 'text-green-700 dark:text-green-400' }}">{{ Money::format($p->amount_cents) }}</td>
                        <td class="px-4 py-3 text-right">@if ($p->status === 'matched' && $p->lease)<a href="{{ route('reports.receipt', $p->id) }}" class="text-sm underline">Receipt</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-500">No payments recorded this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@include('modals.record-payment')
@endsection
