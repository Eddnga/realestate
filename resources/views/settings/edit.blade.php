@extends('layouts.app')
@section('title', 'Settings · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:heading size="xl">Settings</flux:heading>
        <flux:text>Your business details and how payments are shown to tenants.</flux:text>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf @method('PUT')
        <flux:input name="name" label="Business name" :value="old('name', $account->name)" required />
        <flux:input name="paybill_display" label="Paybill or Till number" placeholder="522 533"
                    description="Shown on invoices, SMS and the tenant's page. Tenants use their unit code (e.g. SUN-A4) as the account number."
                    :value="old('paybill_display', $account->paybill_display)" />
        <flux:input name="repair_approval_limit" type="number" min="0" step="1" label="Repairs above this need your approval (KES)"
                    :value="old('repair_approval_limit', $account->repair_approval_limit_cents / 100)" required />
        <div class="flex justify-end"><flux:button type="submit" variant="primary">Save settings</flux:button></div>
    </form>

    <div class="rounded-xl border border-dashed border-zinc-300 p-5 dark:border-zinc-600">
        <flux:heading>Automatic M-Pesa (coming later)</flux:heading>
        <flux:text class="mt-1">Connecting your Paybill so payments record themselves (STK push and Paybill confirmations) comes in a later stage. For now, record payments under Payments.</flux:text>
    </div>
</div>
@endsection
