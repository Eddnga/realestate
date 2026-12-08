@extends('layouts.app')
@section('title', ($isLandlord ? 'Record payment' : 'Record cash').' · RentDesk')

@php use App\Support\Money; use App\Services\PaymentService; @endphp

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        @if ($isLandlord)<flux:link :href="route('payments.index')" class="text-sm">← Payments</flux:link>@endif
        <flux:heading size="xl" class="mt-2">{{ $isLandlord ? 'Record a payment' : 'Record a cash payment' }}</flux:heading>
        <flux:text>{{ $isLandlord ? 'It goes onto the tenant\'s oldest unpaid invoice and they get an SMS receipt.' : 'Your landlord approves it before it counts.' }}</flux:text>
    </div>

    <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" x-data="{ method: @js(old('method', $isLandlord ? 'mpesa' : 'cash')) }"
          class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf

        <div>
            <label for="lease_id" class="mb-2 block text-sm font-medium">Tenant</label>
            <select id="lease_id" name="lease_id" required class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
                <option value="">Choose a tenant…</option>
                @foreach ($leases as $l)
                    @php $bal = (int) ($balances[$l->id] ?? 0); @endphp
                    <option value="{{ $l->id }}" @selected((int) old('lease_id', $selected) === $l->id)>{{ $l->unit->code }} · {{ $l->tenant->user->name }}{{ $bal ? ' · owes '.Money::format($bal) : ' · paid up' }}</option>
                @endforeach
            </select>
            @error('lease_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        @if ($isLandlord)
            <div>
                <div class="mb-2 text-sm font-medium">How did they pay?</div>
                <div class="flex flex-wrap gap-2">
                    @foreach (PaymentService::METHODS as $v => $l)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm"
                               :class="method === '{{ $v }}' ? 'border-zinc-900 dark:border-white' : 'border-zinc-200 dark:border-zinc-700'">
                            <input type="radio" name="method" value="{{ $v }}" x-model="method" class="accent-zinc-800"> {{ $l }}
                        </label>
                    @endforeach
                </div>
            </div>
        @else
            <input type="hidden" name="method" value="cash">
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input name="amount" type="number" min="1" step="1" label="Amount (KES)" :value="old('amount')" required />
            <flux:input name="paid_at" type="date" label="Date paid" :value="old('paid_at', now()->toDateString())" :max="now()->toDateString()" required />
        </div>

        <div>
            <label for="reference" class="mb-2 block text-sm font-medium" x-text="method === 'mpesa' ? 'M-Pesa code' : 'Reference (optional)'">M-Pesa code</label>
            <input id="reference" name="reference" value="{{ old('reference') }}" x-bind:required="method === 'mpesa'"
                   x-bind:placeholder="method === 'mpesa' ? 'QLA3K9X1TZ' : 'Receipt book no. or bank ref'"
                   class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base uppercase shadow-xs dark:border-white/10 dark:bg-white/10">
            <p class="mt-1 text-xs text-zinc-500" x-show="method === 'mpesa'">From the M-Pesa message. Each code can only be recorded once.</p>
            @error('reference')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <flux:input type="file" name="proof" accept="image/*,.pdf" label="Photo of receipt (optional)" />
        <flux:textarea name="note" label="Note (optional)" rows="2">{{ old('note') }}</flux:textarea>

        <div class="flex justify-end gap-2">
            <flux:button type="submit" variant="primary" icon="check">{{ $isLandlord ? 'Record payment' : 'Send for approval' }}</flux:button>
        </div>
    </form>
</div>
@endsection
