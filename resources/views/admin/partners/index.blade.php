@extends('layouts.app')
@section('title', 'Referral partners · RentDesk')
@php use App\Support\Money; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Referral partners</flux:heading>
            <flux:text>People who sell RentDesk. Each gets a link and code; they earn their share of every subscription payment from the landlords they bring in.</flux:text>
        </div>
        <flux:button icon="user-plus" variant="primary" onclick="openModal('add-partner')">Add partner</flux:button>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        @foreach ([['Active partners', $totals['partners']], ['Accounts referred', $totals['accounts']], ['Owed now', Money::format($totals['owed'])], ['Paid out', Money::format($totals['paid'])]] as [$l, $v])
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">{{ $l }}</div><div class="mt-1 text-2xl font-bold">{{ $v }}</div></div>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">Partner</th><th class="px-4 py-3">Code</th><th class="px-4 py-3">Share</th><th class="px-4 py-3 text-right">Accounts</th><th class="px-4 py-3 text-right">Earned</th><th class="px-4 py-3 text-right">Owed</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody>
            @forelse ($partners as $p)
                <tr class="border-t border-zinc-200 dark:border-zinc-700">
                    <td class="px-4 py-3"><a href="{{ route('admin.partners.show', $p->id) }}" class="font-medium hover:underline">{{ $p->name }}</a>
                        @if ($p->status === 'paused')<span class="ml-1 rounded-full bg-zinc-100 px-2 py-0.5 text-xs text-zinc-600 dark:bg-zinc-800">paused</span>@endif
                        <div class="text-xs text-zinc-500">{{ $p->phone ? \App\Support\Phone::display($p->phone) : $p->email }}</div></td>
                    <td class="px-4 py-3 font-mono">{{ $p->code }}</td>
                    <td class="px-4 py-3">{{ $p->ratePercent() }} <span class="text-xs text-zinc-500">{{ $p->duration_months ? 'for '.$p->duration_months.' mo' : 'always' }}</span></td>
                    <td class="px-4 py-3 text-right">{{ $p->accounts_count }}</td>
                    <td class="px-4 py-3 text-right">{{ Money::format((int) $p->earned_cents) }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ Money::format((int) $p->owed_cents) }}</td>
                    <td class="px-4 py-3 text-right"><flux:button size="sm" :href="route('admin.partners.show', $p->id)">Open</flux:button></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-500">No partners yet. Add someone who sells RentDesk for you.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<flux:modal name="add-partner" class="w-full max-w-lg">
    <form method="POST" action="{{ route('admin.partners.store') }}" class="flex flex-col gap-4" data-modal-form="add-partner">
        @csrf <input type="hidden" name="_modal" value="add-partner">
        <flux:heading size="lg">Add a referral partner</flux:heading>
        @include('admin.partners.form', ['partner' => null])
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Add partner</flux:button>
        </div>
    </form>
</flux:modal>
@endsection
