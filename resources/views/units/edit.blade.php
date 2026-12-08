@extends('layouts.app')
@section('title', 'Edit '.$unit->code.' · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:link :href="route('landlord.properties.show', $unit->property_id)" class="text-sm">← {{ $unit->property->name }}</flux:link>
        <flux:heading size="xl" class="mt-2">Edit room {{ $unit->code }}</flux:heading>
        <flux:text>Prices come from the unit type; you can set a different price for this room only. Changes apply from the next invoice. A current tenant's rent is set on their lease.</flux:text>
    </div>

    <form method="POST" action="{{ route('landlord.units.update', $unit->id) }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700"
          x-data="{ types: @js($types->mapWithKeys(fn ($t) => [$t->id => ['rent' => $t->rent_cents / 100, 'garbage' => $t->garbage_fee_cents / 100, 'deposit' => $t->deposit_cents / 100]])),
                    applyType(id) { const t = this.types[id]; if (! t) return;
                        this.$root.querySelector('input[name=rent]').value = t.rent;
                        this.$root.querySelector('input[name=garbage_fee]').value = t.garbage;
                        this.$root.querySelector('input[name=deposit]').value = t.deposit; } }">
        @csrf @method('PUT')

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="unit_type_id" class="mb-2 block text-sm font-medium">Unit type</label>
                <select id="unit_type_id" name="unit_type_id" x-on:change="applyType($event.target.value)" required
                        class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
                    @if (! $unit->unit_type_id)<option value="">Choose…</option>@endif
                    @foreach ($types as $t)
                        <option value="{{ $t->id }}" @selected((int) old('unit_type_id', $unit->unit_type_id) === $t->id)>{{ $t->name }} · {{ \App\Support\Money::format($t->rent_cents) }}</option>
                    @endforeach
                </select>
                @error('unit_type_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                @if ($types->isEmpty())<p class="mt-1 text-xs text-zinc-500">Add unit types on the property page first.</p>@endif
            </div>
            <flux:input name="floor" label="Floor" :value="old('floor', $unit->floor)" />
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <flux:input name="rent" type="number" min="0" step="1" label="Rent (KES)" :value="old('rent', $unit->rent_cents / 100)" required />
            <flux:input name="garbage_fee" type="number" min="0" step="1" label="Garbage (KES)" :value="old('garbage_fee', $unit->garbage_fee_cents / 100)" />
            <flux:input name="deposit" type="number" min="0" step="1" label="Deposit (KES)" :value="old('deposit', $unit->deposit_cents / 100)" />
        </div>

        <flux:input name="meter_no" label="Water meter number" :value="old('meter_no', $unit->meter_no)" />

        <flux:select name="status" label="Status">
            @foreach (['vacant' => 'Vacant', 'reserved' => 'Reserved', 'under_repair' => 'Under repair', 'occupied' => 'Occupied'] as $v => $l)
                <flux:select.option :value="$v" :selected="old('status', $unit->status) === $v">{{ $l }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="flex justify-end gap-2">
            <flux:button :href="route('landlord.properties.show', $unit->property_id)" variant="ghost">Cancel</flux:button>
            <flux:button type="submit" variant="primary">Save room</flux:button>
        </div>
    </form>
</div>
@endsection
