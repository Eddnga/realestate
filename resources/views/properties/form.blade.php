@extends('layouts.app')
@section('title', ($property->exists ? 'Edit '.$property->name : 'Add property').' · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:link :href="$property->exists ? route('landlord.properties.show', $property->id) : route('landlord.properties')" class="text-sm">← Back</flux:link>
        <flux:heading size="xl" class="mt-2">{{ $property->exists ? 'Edit '.$property->name : 'Add a property' }}</flux:heading>
    </div>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $property->exists ? route('landlord.properties.update', $property->id) : route('landlord.properties.store') }}"
          class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        @csrf
        @if ($property->exists) @method('PUT') @endif

        <flux:input name="name" label="Property name" placeholder="Sunrise Apartments" :value="old('name', $property->name)" required />

        @if ($property->exists)
            <div>
                <div class="text-sm font-medium">Code</div>
                <div class="mt-1 text-sm text-zinc-500"><b class="text-zinc-900 dark:text-white">{{ $property->code_prefix }}</b> · fixed, because tenants use it in their Paybill account number (e.g. {{ $property->code_prefix }}-A4).</div>
            </div>
        @else
            <flux:input name="code_prefix" label="Short code" description="2–6 letters. Unit account numbers become CODE-A4, e.g. SUN-A4. Can't be changed later." placeholder="SUN" maxlength="6" class="uppercase" :value="old('code_prefix')" required />
        @endif

        <flux:input name="location" label="Location" placeholder="Kasarani, Nairobi" :value="old('location', $property->location)" />

        <flux:select name="type" label="Type">
            @foreach (['residential' => 'Residential', 'commercial' => 'Commercial (shops, offices)', 'mixed' => 'Mixed'] as $v => $l)
                <flux:select.option :value="$v" :selected="old('type', $property->type) === $v">{{ $l }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input name="water_rate" type="number" step="0.01" min="0" label="Water rate (KES per unit)" placeholder="150"
                        :value="old('water_rate', $property->water_rate_cents ? $property->water_rate_cents / 100 : '')" />
            <flux:input name="water_min_charge" type="number" step="0.01" min="0" label="Minimum water charge (KES)" placeholder="0"
                        :value="old('water_min_charge', $property->water_min_charge_cents ? $property->water_min_charge_cents / 100 : '')" />
        </div>

        <flux:select name="missing_reading_rule" label="If a water reading is missing on billing day">
            <flux:select.option value="hold" :selected="old('missing_reading_rule', $property->missing_reading_rule) === 'hold'">Wait for the reading before sending the invoice</flux:select.option>
            <flux:select.option value="average" :selected="old('missing_reading_rule', $property->missing_reading_rule) === 'average'">Bill the 3-month average, correct it next month</flux:select.option>
        </flux:select>

        <div>
            <flux:input type="file" name="photo" accept="image/*" label="Photo (optional)" />
            @if ($property->photo_path)
                <img src="{{ asset('storage/'.$property->photo_path) }}" alt="" class="mt-3 h-28 rounded-lg object-cover">
            @endif
        </div>

        <div class="flex justify-end gap-2">
            <flux:button :href="$property->exists ? route('landlord.properties.show', $property->id) : route('landlord.properties')" variant="ghost">Cancel</flux:button>
            <flux:button type="submit" variant="primary">{{ $property->exists ? 'Save changes' : 'Add property' }}</flux:button>
        </div>
    </form>
</div>
@endsection
