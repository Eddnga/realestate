@extends('layouts.app')
@section('title', 'Edit '.$unit->code.' · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:link :href="route('landlord.properties.show', $unit->property_id)" class="text-sm">← {{ $unit->property->name }}</flux:link>
        <flux:heading size="xl" class="mt-2">Edit unit {{ $unit->code }}</flux:heading>
        <flux:text>Changes to rent and garbage fee apply from the next invoice. A current tenant's rent is set on their lease.</flux:text>
    </div>

    <form method="POST" action="{{ route('units.update', $unit->id) }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf @method('PUT')

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:select name="type" label="Type">
                @foreach ($types as $t)
                    <flux:select.option :value="$t" :selected="old('type', $unit->type) === $t">{{ $t }}</flux:select.option>
                @endforeach
            </flux:select>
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
            <flux:button type="submit" variant="primary">Save unit</flux:button>
        </div>
    </form>
</div>
@endsection
