@extends('layouts.app')
@section('title', 'All accounts · RentDesk')

@php
    use App\Support\Money;
    $chip = ['active' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300', 'trial' => 'bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300',
        'grace' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300', 'read_only' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        'suspended' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'];
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Landlord accounts</flux:heading>
            <flux:text>Every landlord on RentDesk. Record renewals, extend trials and add SMS credits here.</flux:text>
        </div>
        <form method="GET" class="w-64"><flux:input name="q" icon="magnifying-glass" placeholder="Search accounts" :value="$search" /></form>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        @foreach (['accounts' => 'Accounts', 'active' => 'Paying', 'trial' => 'On trial', 'lapsed' => 'Lapsed'] as $k => $l)
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700"><div class="text-sm text-zinc-500">{{ $l }}</div><div class="mt-1 text-3xl font-bold">{{ $totals[$k] }}</div></div>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">Account</th><th class="px-4 py-3">Plan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Units</th><th class="px-4 py-3 text-right">SMS</th><th class="px-4 py-3">Joined</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody>
            @foreach ($accounts as $a)
                @php $ends = match ($a->status) { 'trial' => $a->trial_ends_at, 'active' => $a->renews_at, 'grace' => $a->grace_ends_at, default => null }; @endphp
                <tr class="border-t border-zinc-200 dark:border-zinc-700">
                    <td class="px-4 py-3"><div class="font-medium">{{ $a->name }}</div><div class="text-xs text-zinc-500">{{ $a->properties_count }} properties · {{ $a->memberships_count }} people{{ $a->referralPartner ? ' · via '.$a->referralPartner->name : '' }}</div></td>
                    <td class="px-4 py-3">{{ $a->plan?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $chip[$a->status] ?? 'bg-zinc-100' }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
                        @if ($ends)<div class="mt-1 text-xs text-zinc-500">{{ $ends->isFuture() ? 'until' : 'ended' }} {{ $ends->format('j M') }}</div>@endif
                    </td>
                    <td class="px-4 py-3 text-right">{{ $a->units_count }}{{ $a->plan?->max_units ? ' / '.$a->plan->max_units : '' }}</td>
                    <td class="px-4 py-3 text-right">{{ number_format($a->sms_balance) }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $a->created_at->format('j M Y') }}</td>
                    <td class="px-4 py-3 text-right"><flux:button size="sm" onclick="openModal('manage-{{ $a->id }}')">Manage</flux:button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $accounts->links() }}
</div>

@foreach ($accounts as $a)
    <flux:modal name="manage-{{ $a->id }}" class="w-full max-w-lg">
        <div class="flex flex-col gap-6" x-data="{ tab: 'renew' }">
            <div>
                <flux:heading size="lg">{{ $a->name }}</flux:heading>
                <flux:text class="mt-1">{{ $a->plan?->name ?? 'No plan' }} · {{ str_replace('_', ' ', $a->status) }} · {{ number_format($a->sms_balance) }} SMS credits</flux:text>
            </div>
            <div class="flex flex-wrap rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
                @foreach (['renew' => 'Record payment', 'trial' => 'Extend trial', 'credits' => 'SMS credits', 'status' => 'Status', 'partner' => 'Partner'] as $k => $l)
                    <button type="button" x-on:click="tab = '{{ $k }}'" :class="tab === '{{ $k }}' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500'" class="flex-1 rounded-md px-3 py-1.5 font-medium">{{ $l }}</button>
                @endforeach
            </div>

            <form method="POST" action="{{ route('admin.accounts.update', $a->id) }}" x-show="tab === 'renew'" class="flex flex-col gap-4">
                @csrf @method('PUT') <input type="hidden" name="action" value="renew">
                <flux:select name="plan_id" label="Plan">
                    @foreach ($plans as $p)<flux:select.option :value="$p->id" :selected="$a->plan_id === $p->id">{{ $p->name }} · {{ $p->per_unit_cents ? Money::format($p->per_unit_cents).'/unit' : Money::format($p->price_cents) }}</flux:select.option>@endforeach
                </flux:select>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input name="months" type="number" min="1" max="24" value="1" label="Months paid" required />
                    <flux:input name="amount" type="number" min="0" label="Amount (KES)" placeholder="Plan price × months" />
                </div>
                <flux:input name="reference" label="M-Pesa code (optional)" class="uppercase" />
                <flux:button type="submit" variant="primary">Activate</flux:button>
            </form>

            <form method="POST" action="{{ route('admin.accounts.update', $a->id) }}" x-show="tab === 'trial'" x-cloak class="flex flex-col gap-4">
                @csrf @method('PUT') <input type="hidden" name="action" value="trial">
                <flux:input name="days" type="number" min="1" max="90" value="7" label="Add days to the trial" required />
                <flux:button type="submit" variant="primary">Extend trial</flux:button>
            </form>

            <form method="POST" action="{{ route('admin.accounts.update', $a->id) }}" x-show="tab === 'credits'" x-cloak class="flex flex-col gap-4">
                @csrf @method('PUT') <input type="hidden" name="action" value="credits">
                <flux:input name="credits" type="number" value="500" label="SMS credits to add" description="Negative to remove." required />
                <flux:button type="submit" variant="primary">Update credits</flux:button>
            </form>

            <form method="POST" action="{{ route('admin.accounts.update', $a->id) }}" x-show="tab === 'status'" x-cloak class="flex flex-col gap-4">
                @csrf @method('PUT') <input type="hidden" name="action" value="status">
                <flux:select name="status" label="Status">
                    @foreach (['trial' => 'Trial', 'active' => 'Active', 'grace' => 'Grace (renew soon)', 'read_only' => 'Read-only', 'suspended' => 'Suspended'] as $v => $l)
                        <flux:select.option :value="$v" :selected="$a->status === $v">{{ $l }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:button type="submit" variant="primary">Save status</flux:button>
            </form>

            <form method="POST" action="{{ route('admin.accounts.partner', $a->id) }}" x-show="tab === 'partner'" x-cloak class="flex flex-col gap-4">
                @csrf @method('PUT')
                <flux:select name="referral_partner_id" label="Referred by" description="Their share applies to payments recorded from now on.">
                    <flux:select.option value="">Nobody</flux:select.option>
                    @foreach ($partners as $p)<flux:select.option :value="$p->id" :selected="$a->referral_partner_id === $p->id">{{ $p->name }} ({{ $p->code }}){{ $p->status === 'paused' ? ' · paused' : '' }}</flux:select.option>@endforeach
                </flux:select>
                <flux:button type="submit" variant="primary">Save partner</flux:button>
            </form>
        </div>
    </flux:modal>
@endforeach
@endsection
