@extends('layouts.app')
@section('title', 'Invoice INV-'.str_pad($invoice->id, 5, '0', STR_PAD_LEFT).' · RentDesk')

@php
    use App\Support\Money;
    $lease = $invoice->lease; $unit = $lease->unit; $tenant = $lease->tenant->user;
    $paid = $invoice->total_cents - $invoice->balance_cents;
    $editable = ! in_array($invoice->status, ['void']);
    $methods = ['stk' => 'M-Pesa', 'paybill' => 'M-Pesa', 'qr_stk' => 'M-Pesa', 'mpesa' => 'M-Pesa', 'cash' => 'Cash', 'bank' => 'Bank'];
@endphp

@section('content')
<div class="mx-auto flex max-w-4xl flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:link :href="route('invoices.index', ['period' => $invoice->period])" class="text-sm">← Invoices</flux:link>
        <div class="flex flex-wrap gap-2">
            @if ($invoice->status === 'draft')
                <form method="POST" action="{{ route('invoices.release', $invoice->id) }}">@csrf
                    <flux:button size="sm" type="submit" icon="paper-airplane">Send without water</flux:button>
                </form>
            @endif
            @if ($invoice->balance_cents > 0 && ! in_array($invoice->status, ['void', 'draft']))
                <flux:button size="sm" variant="primary" icon="banknotes" onclick="openModal('record-payment', {lease_id: {{ $lease->id }}, amount: {{ (int) ($invoice->balance_cents / 100) }}})">Record payment</flux:button>
            @endif
            @if ($editable)
                <form method="POST" action="{{ route('invoices.void', $invoice->id) }}" onsubmit="return confirm('Void this invoice? Payments on it go back to the tenant\'s credit.')">@csrf
                    <flux:button size="sm" type="submit" variant="ghost" icon="x-circle">Void</flux:button>
                </form>
            @endif
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="text-sm text-zinc-500">INV-{{ str_pad($invoice->id, 5, '0', STR_PAD_LEFT) }} · {{ \Carbon\Carbon::createFromFormat('Y-m', $invoice->period)->format('F Y') }}</div>
                <flux:heading size="xl" class="mt-1">{{ $tenant->name }}</flux:heading>
                <flux:text>{{ $unit->code }} · {{ $unit->property->name }} · due {{ $invoice->due_date->format('j M Y') }}</flux:text>
            </div>
            <div class="text-right">
                <div class="text-sm text-zinc-500">Balance</div>
                <div class="text-3xl font-bold {{ $invoice->balance_cents && $invoice->status !== 'draft' ? 'text-red-600 dark:text-red-400' : '' }}">{{ Money::format($invoice->balance_cents) }}</div>
                <div class="text-xs text-zinc-500">{{ ['paid' => 'Paid in full', 'partial' => 'Part paid', 'open' => 'Unpaid', 'draft' => 'Waiting for the water reading', 'void' => 'Void'][$invoice->status] }}</div>
            </div>
        </div>

        <table class="mt-6 w-full text-sm">
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="py-2.5">{{ $item->description }}</td>
                        <td class="py-2.5 text-right whitespace-nowrap">{{ Money::format($item->amount_cents) }}</td>
                        <td class="w-8 py-2.5 text-right">
                            @if ($editable && in_array($item->type, ['charge', 'penalty', 'adjustment']))
                                <form method="POST" action="{{ route('invoices.items.destroy', [$invoice->id, $item->id]) }}">@csrf @method('DELETE')
                                    <button type="submit" class="text-zinc-400 hover:text-red-600" aria-label="Remove line"><flux:icon.x-mark variant="micro" /></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="border-t-2 border-zinc-300 font-semibold dark:border-zinc-600"><td class="py-2.5">Total</td><td class="py-2.5 text-right">{{ Money::format($invoice->total_cents) }}</td><td></td></tr>
                <tr><td class="py-1 text-zinc-500">Paid</td><td class="py-1 text-right text-zinc-500">{{ Money::format($paid) }}</td><td></td></tr>
            </tbody>
        </table>

        @if ($editable)
            <flux:modal.trigger name="add-line">
                <flux:button size="sm" icon="plus" class="mt-4">Add a charge, penalty or adjustment</flux:button>
            </flux:modal.trigger>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" class="mb-2">Payments on this invoice</flux:heading>
        @forelse ($allocations as $a)
            <div class="flex items-center justify-between border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                <div><div class="font-medium">{{ $methods[$a->payment->method] ?? $a->payment->method }}{{ $a->payment->mpesa_code ? ' · '.$a->payment->mpesa_code : '' }}</div><div class="text-xs text-zinc-500">{{ $a->payment->paid_at->format('j M Y') }}</div></div>
                <span class="font-semibold">{{ Money::format($a->amount_cents) }}</span>
            </div>
        @empty
            <flux:text>No payments yet.</flux:text>
        @endforelse
        @if ($credit)
            <flux:text class="mt-3 text-sm">The tenant has {{ Money::format($credit) }} credit that will go to their next invoice.</flux:text>
        @endif
    </div>
</div>
@if ($editable)
    <flux:modal name="add-line" class="w-full max-w-md">
        <form method="POST" action="{{ route('invoices.items.store', $invoice->id) }}" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="_modal" value="add-line">
            <div>
                <flux:heading size="lg">Add a line to this invoice</flux:heading>
                <flux:text class="mt-1">Use a negative amount to reduce the invoice.</flux:text>
            </div>
            <flux:input name="description" label="Description" placeholder="e.g. Late payment fee" :value="old('description')" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <flux:input name="amount" type="number" step="1" label="Amount (KES)" :value="old('amount')" required />
                <flux:select name="type" label="Type">
                    <flux:select.option value="charge">Charge</flux:select.option>
                    <flux:select.option value="penalty">Penalty</flux:select.option>
                    <flux:select.option value="adjustment">Adjustment</flux:select.option>
                </flux:select>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="recurring" value="1" class="accent-zinc-800"> Charge this every month (e.g. parking)</label>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Add line</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
@if ($invoice->balance_cents > 0 && ! in_array($invoice->status, ['void', 'draft']))
    @include('modals.record-payment')
@endif
@endsection
