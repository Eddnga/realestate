@extends('layouts.app')
@section('title', 'Plan · RentDesk')

@php
    use App\Support\Money;
    $status = ['trial' => ['Free trial', 'bg-violet-100 text-violet-700'], 'active' => ['Active', 'bg-green-100 text-green-700'],
        'grace' => ['Renew now', 'bg-orange-100 text-orange-700'], 'read_only' => ['Read-only', 'bg-red-100 text-red-700'],
        'suspended' => ['Suspended', 'bg-red-100 text-red-700']][$account->status] ?? [ucfirst($account->status), 'bg-zinc-100 text-zinc-700'];
    $ends = match ($account->status) { 'trial' => $account->trial_ends_at, 'active' => $account->renews_at, 'grace' => $account->grace_ends_at, default => null };
    $max = $account->plan?->max_units;
@endphp

@section('content')
<div class="mx-auto flex max-w-4xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Plan</flux:heading>
        <flux:text>Your RentDesk subscription.</flux:text>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="text-sm text-zinc-500">Plan</div>
            <div class="mt-1 text-2xl font-bold">{{ $account->plan?->name ?? 'None' }}</div>
            <span class="mt-2 inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $status[1] }}">{{ $status[0] }}</span>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="text-sm text-zinc-500">{{ $account->status === 'grace' ? 'Read-only from' : ($account->status === 'trial' ? 'Trial ends' : 'Renews') }}</div>
            <div class="mt-1 text-2xl font-bold">{{ $ends?->format('j M Y') ?? '—' }}</div>
            @if ($ends)<div class="text-xs text-zinc-500">{{ $ends->isFuture() ? $ends->diffForHumans() : 'ended' }}</div>@endif
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="text-sm text-zinc-500">Units used</div>
            <div class="mt-1 text-2xl font-bold">{{ $units }}{{ $max ? ' / '.$max : '' }}</div>
            @if ($max)<div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full {{ $units >= $max ? 'bg-red-600' : 'bg-accent' }}" style="width: {{ min(100, round($units / $max * 100)) }}%"></div></div>@endif
            <div class="mt-1 text-xs text-zinc-500">{{ number_format($account->sms_balance) }} SMS credits left</div>
        </div>
    </div>

    @if (in_array($account->status, ['grace', 'read_only']))
        <div class="rounded-xl border border-orange-300 bg-orange-50 p-4 text-sm text-orange-900 dark:border-orange-700/60 dark:bg-orange-900/20 dark:text-orange-200">
            {{ $account->status === 'grace' ? 'Your plan has ended. Renew before '.$account->grace_ends_at?->format('j M').' to keep adding tenants and sending SMS.' : 'Your account is read-only. Tenants can still pay; renew to make changes again.' }}
        </div>
    @endif

    <div>
        <flux:heading size="lg" class="mb-3">Plans</flux:heading>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($plans as $p)
                <div class="flex flex-col rounded-xl border p-4 {{ $account->plan_id === $p->id ? 'border-zinc-900 dark:border-white' : 'border-zinc-200 dark:border-zinc-700' }}">
                    <div class="font-semibold">{{ $p->name }}</div>
                    <div class="mt-1 text-2xl font-bold">{{ $p->per_unit_cents ? Money::format($p->per_unit_cents).'/unit' : Money::format($p->price_cents) }}</div>
                    <div class="text-xs text-zinc-500">a month · {{ $p->max_units ? 'up to '.$p->max_units.' units' : 'unlimited units' }}</div>
                    <ul class="mt-3 space-y-1 text-xs text-zinc-600 dark:text-zinc-300">
                        @foreach (['whatsapp' => 'WhatsApp messages', 'reports' => 'Reports & exports', 'sender_id' => 'Your own SMS sender name', 'branding' => 'Your branding'] as $k => $label)
                            @if ($p->hasFeature($k))<li>✓ {{ $label }}</li>@endif
                        @endforeach
                    </ul>
                    @if ($account->plan_id === $p->id)<div class="mt-auto pt-3 text-xs font-semibold">Your plan</div>@endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg">How to renew or top up SMS</flux:heading>
        <flux:text class="mt-1 text-sm">Pay by M-Pesa to RentDesk and send the M-Pesa message to us on WhatsApp with your business name. We switch on your plan or add SMS credits the same day. Online renewal is coming.</flux:text>
    </div>

    @if ($history->isNotEmpty())
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading size="lg" class="mb-2">Payment history</flux:heading>
            @foreach ($history as $h)
                <div class="flex justify-between border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                    <span>{{ $h->plan->name }} · {{ $h->period_start->format('j M Y') }} to {{ $h->period_end->format('j M Y') }}</span>
                    <span class="font-semibold">{{ Money::format($h->amount_cents) }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
