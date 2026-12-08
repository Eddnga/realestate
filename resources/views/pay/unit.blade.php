@extends('layouts.public')
@section('title', 'Pay rent · '.$unit->code)

@php use App\Support\Money; @endphp

@section('content')
    <div>
        <div class="text-sm text-zinc-500">{{ $unit->property->name }}</div>
        <h1 class="text-2xl font-bold">House {{ $unit->label }}</h1>
    </div>

    @if (! $hasTenant)
        <div class="rounded-2xl border border-zinc-200 bg-white p-6 text-center dark:border-zinc-700 dark:bg-zinc-800">
            <div class="font-semibold">No rent due here</div>
            <div class="mt-1 text-sm text-zinc-500">This house has no current tenant.</div>
        </div>
    @else
        <div class="rounded-2xl p-6 {{ $balance ? 'bg-brand text-zinc-900' : 'border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800' }}">
            <div class="text-sm font-semibold">{{ $balance ? 'Amount due' : 'Nothing due' }}</div>
            <div class="mt-1 text-4xl font-extrabold">{{ Money::format($balance) }}</div>
            @if ($latest)
                <div class="mt-4 divide-y divide-black/15 text-sm">
                    @foreach ($latest->items as $item)
                        <div class="flex justify-between gap-3 py-1.5"><span>{{ $item->description }}</span><span class="whitespace-nowrap">{{ Money::format($item->amount_cents) }}</span></div>
                    @endforeach
                    @if ($latest->total_cents !== $latest->balance_cents)
                        <div class="flex justify-between gap-3 py-1.5"><span>Already paid</span><span>− {{ Money::format($latest->total_cents - $latest->balance_cents) }}</span></div>
                    @endif
                    @if ($olderCount)
                        <div class="py-1.5 font-semibold">+ unpaid balance from {{ $olderCount }} earlier {{ Str::plural('month', $olderCount) }}</div>
                    @endif
                </div>
            @else
                <div class="mt-2 text-sm text-zinc-500">Thank you, this house is fully paid.</div>
            @endif
        </div>

        @if ($balance && $account->paybill_display)
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800" x-data="{ copied: null, copy(t, k) { navigator.clipboard?.writeText(t); this.copied = k; setTimeout(() => this.copied = null, 1500) } }">
                <div class="font-semibold">Pay with M-Pesa</div>
                <ol class="mt-3 flex flex-col gap-3 text-sm">
                    <li>1. Open <b>M-PESA</b> → <b>Lipa na M-PESA</b> → <b>Pay Bill</b></li>
                    <li class="flex items-center justify-between gap-2">
                        <span>2. Business number <b class="text-lg">{{ $account->paybill_display }}</b></span>
                        <button type="button" x-on:click="copy(@js(preg_replace('/\s+/', '', $account->paybill_display)), 'pb')" class="rounded-md border border-zinc-200 px-2 py-1 text-xs dark:border-zinc-600" x-text="copied === 'pb' ? 'Copied' : 'Copy'">Copy</button>
                    </li>
                    <li class="flex items-center justify-between gap-2">
                        <span>3. Account number <b class="text-lg">{{ $unit->code }}</b></span>
                        <button type="button" x-on:click="copy(@js($unit->code), 'acc')" class="rounded-md border border-zinc-200 px-2 py-1 text-xs dark:border-zinc-600" x-text="copied === 'acc' ? 'Copied' : 'Copy'">Copy</button>
                    </li>
                    <li>4. Amount <b>{{ number_format($balance / 100) }}</b>, then your M-PESA PIN</li>
                </ol>
                <p class="mt-3 text-xs text-zinc-500">Anyone can pay for this house. The tenant gets an SMS receipt once it's recorded.</p>
            </div>
        @endif
    @endif

    @if ($fromProperty)
        <a href="{{ route('pay.property', $fromProperty) }}" class="text-center text-sm underline">A different house</a>
    @endif
@endsection
