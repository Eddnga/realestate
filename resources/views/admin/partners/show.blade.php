@extends('layouts.app')
@section('title', $partner->name.' · Referral partners')
@php use App\Support\Money; @endphp

@section('content')
<div class="flex flex-col gap-6" x-data="{ copied: false }">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:link :href="route('admin.partners')" class="text-sm">← Partners</flux:link>
            <flux:heading size="xl" class="mt-1">{{ $partner->name }}</flux:heading>
            <flux:text>{{ $partner->ratePercent() }} of every payment {{ $partner->duration_months ? 'for '.$partner->duration_months.' months after each signup' : 'for as long as the landlord pays' }}{{ $partner->status === 'paused' ? ' · paused' : '' }}</flux:text>
        </div>
        <div class="flex gap-2">
            <flux:button icon="pencil-square" onclick="openModal('edit-partner')">Edit</flux:button>
            <flux:button icon="banknotes" variant="primary" onclick="openModal('payout')" :disabled="! $owed">Pay out {{ Money::format($owed) }}</flux:button>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-4 lg:col-span-1 dark:border-zinc-700">
            <div class="text-sm text-zinc-500">Their signup link</div>
            <div class="mt-1 break-all font-mono text-sm">{{ $partner->link() }}</div>
            <div class="mt-2 flex items-center gap-3 text-sm">
                <button type="button" class="underline" x-on:click="navigator.clipboard.writeText(@js($partner->link())); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy link'">Copy link</button>
                <span class="text-zinc-500">Code <b class="font-mono">{{ $partner->code }}</b></span>
            </div>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Owed now</div><div class="mt-1 text-2xl font-bold">{{ Money::format($owed) }}</div></div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">Paid out so far</div><div class="mt-1 text-2xl font-bold">{{ Money::format($paid) }}</div></div>
    </div>

    <div>
        <flux:heading>Landlords they brought in ({{ $accounts->count() }})</flux:heading>
        <div class="mt-2 overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900"><tr><th class="px-4 py-2">Account</th><th class="px-4 py-2">Plan</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Joined</th><th class="px-4 py-2">Earns until</th></tr></thead>
                <tbody>
                @forelse ($accounts as $a)
                    @php $from = $a->referred_at ?? $a->created_at; @endphp
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-2 font-medium">{{ $a->name }}</td><td class="px-4 py-2">{{ $a->plan?->name ?? '—' }}</td>
                        <td class="px-4 py-2">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</td><td class="px-4 py-2">{{ $from->format('j M Y') }}</td>
                        <td class="px-4 py-2">{{ $partner->duration_months ? $from->copy()->addMonthsNoOverflow($partner->duration_months)->format('j M Y') : 'Always' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-zinc-500">No signups yet. Share the link above.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <flux:heading>Commissions</flux:heading>
        <div class="mt-2 overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900"><tr><th class="px-4 py-2">Date</th><th class="px-4 py-2">Account</th><th class="px-4 py-2 text-right">Landlord paid</th><th class="px-4 py-2 text-right">Share</th><th class="px-4 py-2 text-right">Commission</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr></thead>
                <tbody>
                @forelse ($commissions as $c)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-2 whitespace-nowrap">{{ $c->created_at->format('j M Y') }}</td>
                        <td class="px-4 py-2">{{ $c->account?->name }}</td>
                        <td class="px-4 py-2 text-right">{{ Money::format($c->base_cents) }}</td>
                        <td class="px-4 py-2 text-right">{{ rtrim(rtrim(number_format($c->rate_bps / 100, 2), '0'), '.') }}%</td>
                        <td class="px-4 py-2 text-right font-semibold">{{ Money::format($c->commission_cents) }}</td>
                        <td class="px-4 py-2">
                            @if ($c->status === 'paid') <span class="text-green-700 dark:text-green-400">Paid {{ $c->paid_at?->format('j M') }}</span>@if ($c->paid_reference)<div class="text-xs text-zinc-500">{{ $c->paid_reference }}</div>@endif
                            @elseif ($c->status === 'void') <span class="text-zinc-400 line-through">Cancelled</span>
                            @else <span class="text-amber-700 dark:text-amber-400">Owed</span> @endif
                        </td>
                        <td class="px-4 py-2 text-right">
                            @if ($c->status === 'pending')
                                <form method="POST" action="{{ route('admin.commissions.void', $c->id) }}" onsubmit="return confirm('Cancel this commission? Use this if the landlord\'s payment was refunded.')">@csrf
                                    <button type="submit" class="text-xs text-red-600 underline">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-zinc-500">Nothing earned yet. Commissions appear when a referred landlord's subscription payment is recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $commissions->links() }}</div>
    </div>
</div>

<flux:modal name="edit-partner" class="w-full max-w-lg">
    <form method="POST" action="{{ route('admin.partners.update', $partner->id) }}" class="flex flex-col gap-4" data-modal-form="edit-partner">
        @csrf @method('PUT') <input type="hidden" name="_modal" value="edit-partner">
        <flux:heading size="lg">Edit {{ $partner->name }}</flux:heading>
        @include('admin.partners.form', ['partner' => $partner])
        <flux:text class="text-xs">A new share applies to payments recorded from now on. Commissions already earned keep their rate.</flux:text>
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Save</flux:button>
        </div>
    </form>
</flux:modal>

<flux:modal name="payout" class="w-full max-w-md">
    <form method="POST" action="{{ route('admin.partners.payout', $partner->id) }}" class="flex flex-col gap-4" data-modal-form="payout">
        @csrf <input type="hidden" name="_modal" value="payout">
        <div>
            <flux:heading size="lg">Pay {{ $partner->name }} {{ Money::format($owed) }}</flux:heading>
            <flux:text class="mt-1">Send the money first (M-Pesa or bank), then record it here. All owed commissions are marked paid.</flux:text>
        </div>
        <flux:input name="reference" label="M-Pesa or bank reference" class="uppercase" />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Mark as paid</flux:button>
        </div>
    </form>
</flux:modal>
@endsection
