@extends('layouts.app')
@section('title', 'Move in tenant · RentDesk')

@php use App\Support\Money; @endphp

@section('content')
<div class="mx-auto flex max-w-3xl flex-col gap-6">
    <div>
        <flux:link :href="route('tenants.index')" class="text-sm">← Tenants</flux:link>
        <flux:heading size="xl" class="mt-2">Move in a tenant</flux:heading>
        <flux:text>They'll get an SMS with their rent, due day and how to pay, and can log in with their phone number.</flux:text>
    </div>

    @if ($vacant->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
            <flux:heading size="lg">No vacant units</flux:heading>
            <flux:text class="mt-1">Every unit has a tenant. Add units to a property first.</flux:text>
            @if ($currentRole === \App\Enums\Role::Landlord)
                <flux:button :href="route('landlord.properties')" class="mt-4">Go to properties</flux:button>
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('tenants.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6"
              x-data="{ units: @js($vacant->mapWithKeys(fn ($u) => [$u->id => ['rent' => $u->rent_cents / 100, 'deposit' => $u->deposit_cents / 100, 'garbage' => $u->garbage_fee_cents / 100]])),
                        pick(id, keep) {
                            const u = this.units[id]; if (! u) return;
                            const r = this.$root.querySelector('input[name=rent]'), d = this.$root.querySelector('input[name=deposit]');
                            if (! keep || ! r.value) r.value = u.rent;
                            if (! keep || ! d.value) d.value = u.deposit;
                            this.garbage = u.garbage;
                        },
                        garbage: null }"
              x-init="pick($refs.unit.value, true)">
            @csrf

            {{-- Unit --}}
            <div class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">1. Unit and rent</flux:heading>
                <div>
                    <label for="unit_id" class="mb-2 block text-sm font-medium">Unit</label>
                    <select id="unit_id" name="unit_id" x-ref="unit" x-on:change="pick($event.target.value)" required
                            class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
                        @foreach ($vacant->groupBy(fn ($u) => $u->property->name) as $propertyName => $group)
                            <optgroup label="{{ $propertyName }}">
                                @foreach ($group as $u)
                                    <option value="{{ $u->id }}" @selected((int) old('unit_id', $selected) === $u->id)>{{ $u->code }} · {{ $u->type }} · {{ Money::format($u->rent_cents) }}{{ $u->status === 'reserved' ? ' · reserved' : '' }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('unit_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <flux:input name="rent" type="number" min="0" step="1" label="Monthly rent (KES)" :value="old('rent')" required />
                    <flux:input name="deposit" type="number" min="0" step="1" label="Deposit (KES)" :value="old('deposit')" />
                    <flux:input name="billing_day" type="number" min="1" max="28" label="Rent due on day" :value="old('billing_day', 5)" required />
                </div>
                <flux:text class="text-xs" x-show="garbage !== null">Garbage fee for this unit: KES <span x-text="garbage"></span> a month, added to every invoice automatically.</flux:text>

                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:input name="start_date" type="date" label="Move-in date" :value="old('start_date', now()->toDateString())" required />
                    <flux:input name="opening_reading" type="number" min="0" label="Water meter reading at move-in" placeholder="e.g. 1240" :value="old('opening_reading')" />
                </div>
            </div>

            {{-- Tenant --}}
            <div class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">2. Tenant details</flux:heading>
                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:input name="name" label="Full name" :value="old('name')" required />
                    <flux:input name="phone" type="tel" inputmode="tel" label="Phone (M-Pesa number)" placeholder="0712 345 678" :value="old('phone')" required />
                    <flux:input name="id_number" label="ID / passport number" :value="old('id_number')" />
                    <div></div>
                    <flux:input name="next_of_kin_name" label="Next of kin" :value="old('next_of_kin_name')" />
                    <flux:input name="next_of_kin_phone" type="tel" label="Next of kin phone" :value="old('next_of_kin_phone')" />
                </div>
                <div>
                    <flux:input type="file" name="documents[]" multiple accept=".pdf,image/*" label="Documents (optional)" description="ID copy, signed lease. Up to 5 files, 5 MB each." />
                    @error('documents.*')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="send_sms" value="0"><input type="checkbox" name="send_sms" value="1" checked class="accent-zinc-800"> Send welcome SMS</label>
                <div class="flex gap-2">
                    <flux:button :href="route('tenants.index')" variant="ghost">Cancel</flux:button>
                    <flux:button type="submit" variant="primary" icon="user-plus">Move in</flux:button>
                </div>
            </div>
            <flux:text class="text-xs">The deposit and first month's rent will be invoiced automatically once billing (stage 3) is switched on.</flux:text>
        </form>
    @endif
</div>
@endsection
