@extends('layouts.app')
@section('title', 'My rent · RentDesk')

@php
    use App\Support\Money;
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</flux:heading>
        <flux:text>{{ $lease ? $lease->unit->property->name.', house '.$lease->unit->label : 'No active lease' }}</flux:text>
    </div>

    @if (! $lease)
        <div class="rounded-xl border border-zinc-200 p-6 dark:border-zinc-700"><flux:text>No active lease found. Contact your landlord.</flux:text></div>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Balance --}}
            <div class="rounded-xl p-6 {{ $balance ? 'bg-brand text-zinc-900' : 'border border-zinc-200 dark:border-zinc-700' }}">
                <div class="text-sm font-semibold">{{ $balance ? 'Amount due' : 'You are fully paid' }}{{ $invoice ? ' · '.\Carbon\Carbon::createFromFormat('Y-m', $invoice->period)->format('F') : '' }}</div>
                <div class="mt-1 text-4xl font-extrabold whitespace-nowrap">{{ Money::format($balance) }}</div>
                @if ($invoice)
                    <div class="mt-4 divide-y {{ $balance ? 'divide-black/15' : 'divide-zinc-200 dark:divide-zinc-700' }} text-sm">
                        @foreach ($invoice->items as $item)
                            <div class="flex justify-between gap-3 py-1.5"><span>{{ $item->description }}</span><span class="whitespace-nowrap">{{ Money::format($item->amount_cents) }}</span></div>
                        @endforeach
                        <div class="flex justify-between gap-3 py-1.5 font-semibold"><span>Paid so far</span><span class="whitespace-nowrap">{{ Money::format($invoice->total_cents - $invoice->balance_cents) }}</span></div>
                    </div>
                @endif
                @if ($balance)
                    @if ($account?->paybill_display)
                        <div class="mt-4 rounded-lg bg-white/70 p-4 text-sm text-zinc-900">
                            <div class="font-semibold">Pay with M-Pesa</div>
                            <ol class="mt-1 list-decimal space-y-0.5 pl-5">
                                <li>Lipa na M-Pesa → Pay Bill</li>
                                <li>Business number <b>{{ $account->paybill_display }}</b></li>
                                <li>Account number <b>{{ $lease->unit->code }}</b></li>
                                <li>Amount <b>{{ number_format($balance / 100) }}</b>, then your PIN</li>
                            </ol>
                            <div class="mt-2 text-xs text-zinc-600">Your landlord records it and you'll get an SMS receipt.</div>
                        </div>
                    @endif
                @endif
            </div>

            <div class="flex flex-col gap-6">
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div class="mb-2 flex items-center justify-between"><flux:heading size="lg">Recent payments</flux:heading><a href="{{ route('tenant.payments') }}" class="text-sm underline">Receipts & statement</a></div>
                    @forelse ($payments as $pay)
                        <div class="flex items-center justify-between border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                            <div><div class="font-medium">{{ Money::format($pay->amount_cents) }}</div><div class="text-xs text-zinc-500">{{ $pay->paid_at->format('j M Y') }}{{ $pay->mpesa_code ? ' · '.$pay->mpesa_code : '' }}</div></div>
                            <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800 dark:bg-green-900/40 dark:text-green-300">Paid</span>
                        </div>
                    @empty
                        <flux:text>No payments yet.</flux:text>
                    @endforelse
                </div>

                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div class="mb-2 flex items-center justify-between"><flux:heading size="lg">My repairs</flux:heading><flux:modal.trigger name="report-problem"><flux:button size="sm" icon="plus">Report a problem</flux:button></flux:modal.trigger></div>
                    @forelse ($repairs as $r)
                        <div class="flex items-center justify-between border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                            <div><div class="font-medium">{{ $r->title }}</div><div class="text-xs text-zinc-500">{{ $r->created_at->format('j M') }}</div></div>
                            <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">{{ str_replace('_', ' ', ucfirst($r->status)) }}</span>
                        </div>
                    @empty
                        <flux:text>No repair requests.</flux:text>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@if ($lease)
    @include('modals.report-problem')
@endif
@endsection
