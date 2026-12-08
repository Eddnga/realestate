@extends('layouts.app')
@section('title', 'Settings · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Settings</flux:heading>
        <flux:text>Your business details, how payments are shown to tenants, reminders and late fees.</flux:text>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf @method('PUT')
        <flux:input name="name" label="Business name" :value="old('name', $account->name)" required />
        <flux:input name="paybill_display" label="Paybill or Till number" placeholder="522 533"
                    description="Shown on invoices, SMS and the tenant's page. Tenants use their unit code (e.g. SUN-A4) as the account number."
                    :value="old('paybill_display', $account->paybill_display)" />
        <flux:input name="repair_approval_limit" type="number" min="0" step="1" label="Repairs above this need your approval (KES)"
                    :value="old('repair_approval_limit', $account->repair_approval_limit_cents / 100)" required />

        <div class="border-t border-zinc-200 pt-5 dark:border-zinc-700">
            <flux:heading>Rent reminders (SMS)</flux:heading>
            <flux:text class="text-sm">Sent automatically at 8am to tenants who still owe.</flux:text>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input name="reminder_days_before" type="number" min="0" max="14" label="Days before the due date" description="0 = no reminder before"
                        :value="old('reminder_days_before', $account->reminder_days_before)" required />
            <flux:input name="reminder_days_after" label="Days after the due date" placeholder="1, 7" description="Comma separated. Empty = none."
                        :value="old('reminder_days_after', $account->reminder_days_after)" />
        </div>

        <div class="border-t border-zinc-200 pt-5 dark:border-zinc-700" x-data="{ type: @js(old('late_fee_type', $account->late_fee_type)) }">
            <flux:heading>Late fee</flux:heading>
            <flux:text class="text-sm">Added once to an invoice that's still unpaid this many days after the due date.</flux:text>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (['none' => 'No late fee', 'flat' => 'Fixed amount', 'percent' => '% of the invoice'] as $v => $l)
                    <label class="flex cursor-pointer items-center rounded-lg border border-zinc-200 px-3 py-2 text-sm has-[:checked]:border-zinc-900 has-[:checked]:font-semibold dark:border-zinc-700 dark:has-[:checked]:border-white">
                        <input type="radio" name="late_fee_type" value="{{ $v }}" x-model="type" class="sr-only"> {{ $l }}
                    </label>
                @endforeach
            </div>
            <div class="mt-4 grid gap-5 sm:grid-cols-2" x-show="type !== 'none'" x-cloak>
                <flux:input name="late_fee_value" type="number" min="0" step="0.5"
                            x-bind:placeholder="type === 'percent' ? '5' : '500'"
                            label="Amount (KES) or percent" :value="old('late_fee_value', $account->late_fee_value / 100)" />
                <flux:input name="late_fee_after_days" type="number" min="1" max="60" label="Days late before it's added"
                            :value="old('late_fee_after_days', $account->late_fee_after_days)" />
            </div>
            <input type="hidden" name="late_fee_after_days" value="{{ $account->late_fee_after_days }}" x-bind:disabled="type !== 'none'">
        </div>

        <div class="flex justify-end"><flux:button type="submit" variant="primary">Save settings</flux:button></div>
    </form>

    <div class="rounded-xl border border-dashed border-zinc-300 p-5 dark:border-zinc-600">
        <flux:heading>Automatic M-Pesa (coming later)</flux:heading>
        <flux:text class="mt-1">Connecting your Paybill so payments record themselves (STK push and Paybill confirmations) comes in a later stage. For now, record payments under Payments.</flux:text>
    </div>
</div>
@endsection
