@extends('layouts.print')
@section('title', 'Receipt · '.$payment->lease->tenant->user->name)

@php use App\Support\Money; @endphp

@section('content')
    <div class="flex items-start justify-between gap-6">
        <div>
            <div class="text-xl font-bold">{{ $account->name }}</div>
            <div class="text-sm text-zinc-500">{{ $payment->lease->unit->property->name }}</div>
        </div>
        <div class="text-right">
            <div class="text-2xl font-bold">Receipt</div>
            <div class="text-sm text-zinc-500">RCT-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>
    </div>

    <div class="mt-8 text-center">
        <div class="text-sm text-zinc-500">Received with thanks</div>
        <div class="mt-1 text-4xl font-extrabold">{{ Money::format($payment->amount_cents) }}</div>
        <div class="mt-1 text-sm">from <b>{{ $payment->lease->tenant->user->name }}</b> for house <b>{{ $payment->lease->unit->code }}</b></div>
    </div>

    <dl class="mt-8 grid grid-cols-2 gap-4 rounded-lg bg-zinc-50 p-4 text-sm">
        <div><dt class="text-xs text-zinc-500">Date</dt><dd class="font-medium">{{ $payment->paid_at->format('j F Y') }}</dd></div>
        <div><dt class="text-xs text-zinc-500">Paid by</dt><dd class="font-medium">{{ \App\Services\PaymentService::label($payment->method) }}</dd></div>
        <div><dt class="text-xs text-zinc-500">Reference</dt><dd class="font-medium">{{ $payment->mpesa_code ?? $payment->account_ref ?? '—' }}</dd></div>
        <div><dt class="text-xs text-zinc-500">Balance after this payment</dt><dd class="font-medium">{{ Money::format($balance) }}</dd></div>
    </dl>

    @if ($allocations->isNotEmpty())
        <table class="mt-6 w-full text-sm">
            <thead class="border-b border-zinc-300 text-left text-xs uppercase tracking-wide text-zinc-500"><tr><th class="py-2">Paid towards</th><th class="py-2 text-right">Amount</th></tr></thead>
            <tbody>
                @foreach ($allocations as $a)
                    <tr class="border-b border-zinc-100"><td class="py-1.5">Invoice INV-{{ str_pad($a->invoice_id, 5, '0', STR_PAD_LEFT) }} · {{ \Carbon\Carbon::createFromFormat('Y-m', $a->invoice->period)->format('F Y') }}</td><td class="py-1.5 text-right">{{ Money::format($a->amount_cents) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="mt-8 text-center text-xs text-zinc-400">Recorded by {{ $payment->recorder?->name ?? $account->name }} · RentDesk</p>
@endsection
