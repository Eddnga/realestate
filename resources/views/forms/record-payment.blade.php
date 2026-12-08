{{-- Record a payment (landlord) or cash (caretaker). Used by the Record payment modal and /payments/record. --}}
@php
    if (! isset($leases)) { [$leases, $balances] = \App\Support\FormOptions::payableLeases(); }
    $selected ??= null;
    $isLandlord ??= ($currentRole ?? null) === \App\Enums\Role::Landlord;
@endphp
<form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" x-data="{ method: @js(old('method', $isLandlord ? 'mpesa' : 'cash')) }"
      class="flex flex-col gap-5 {{ ($inModal ?? false) ? '' : 'rounded-xl border border-zinc-200 p-6 dark:border-zinc-700' }}" data-modal-form="record-payment">
    @csrf
    <input type="hidden" name="_modal" value="record-payment">

    <div>
        <label for="payment_lease_id" class="mb-2 block text-sm font-medium">Tenant</label>
        <select id="payment_lease_id" name="lease_id" required class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
            <option value="">Choose a tenant…</option>
            @foreach ($leases as $l)
                @php $bal = (int) ($balances[$l->id] ?? 0); @endphp
                <option value="{{ $l->id }}" @selected((int) old('lease_id', $selected) === $l->id)>{{ $l->unit->code }} · {{ $l->tenant->user->name }}{{ $bal ? ' · owes '.\App\Support\Money::format($bal) : ' · paid up' }}</option>
            @endforeach
        </select>
        @error('lease_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    @if ($isLandlord)
        <div>
            <div class="mb-2 text-sm font-medium">How did they pay?</div>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Services\PaymentService::METHODS as $v => $l)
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
        <label for="payment_reference" class="mb-2 block text-sm font-medium" x-text="method === 'mpesa' ? 'M-Pesa code' : 'Reference (optional)'">M-Pesa code</label>
        <input id="payment_reference" name="reference" value="{{ old('reference') }}" x-bind:required="method === 'mpesa'"
               x-bind:placeholder="method === 'mpesa' ? 'QLA3K9X1TZ' : 'Receipt book no. or bank ref'"
               class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base uppercase shadow-xs dark:border-white/10 dark:bg-white/10">
        <p class="mt-1 text-xs text-zinc-500" x-show="method === 'mpesa'">From the M-Pesa message. Each code can only be recorded once.</p>
        @error('reference')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </div>

    <flux:input type="file" name="proof" accept="image/*,.pdf" label="Photo of receipt (optional)" />
    <flux:textarea name="note" label="Note (optional)" rows="2">{{ old('note') }}</flux:textarea>

    <div class="flex justify-end gap-2">
        @if ($inModal ?? false)<flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>@endif
        <flux:button type="submit" variant="primary" icon="check">{{ $isLandlord ? 'Record payment' : 'Send for approval' }}</flux:button>
    </div>
</form>
