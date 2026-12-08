@extends('layouts.app')
@section('title', $property->name.' · RentDesk')

@php
    use App\Support\Money;
    $occupied = $units->where('status', 'occupied')->count();
    $types = $property->unitTypes;
    $byType = $units->groupBy(fn ($u) => $u->unit_type_id ?? 0);
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div><flux:link :href="route('landlord.properties')" class="text-sm">← All properties</flux:link></div>

    {{-- Header --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="grid md:grid-cols-[280px_1fr]">
            <div class="h-44 md:h-full">
                @if ($property->photo_path)
                    <img src="{{ asset('storage/'.$property->photo_path) }}" alt="{{ $property->name }}" class="h-full w-full object-cover">
                @else
                    <x-building-art />
                @endif
            </div>
            <div class="flex flex-col gap-4 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading size="xl">{{ $property->name }}</flux:heading>
                        <flux:text>{{ $property->location ?: 'No location set' }} · {{ ucfirst($property->type) }} · code {{ $property->code_prefix }}</flux:text>
                    </div>
                    <flux:button size="sm" icon="pencil-square" :href="route('landlord.properties.edit', $property->id)">Edit property</flux:button>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div><div class="text-2xl font-bold">{{ $units->count() }}</div><div class="text-xs text-zinc-500">Rooms</div></div>
                    <div><div class="text-2xl font-bold">{{ $occupied }}</div><div class="text-xs text-zinc-500">Occupied</div></div>
                    <div><div class="text-2xl font-bold">{{ $units->count() - $occupied }}</div><div class="text-xs text-zinc-500">Vacant</div></div>
                    <div><div class="text-2xl font-bold whitespace-nowrap">{{ $property->water_rate_cents ? Money::format($property->water_rate_cents) : '—' }}</div><div class="text-xs text-zinc-500">Water per unit</div></div>
                </div>
                <div class="text-sm text-zinc-500">
                    Caretaker{{ $property->caretakers->count() === 1 ? '' : 's' }}: {{ $property->caretakers->pluck('name')->join(', ') ?: 'none yet' }} ·
                    <flux:link :href="route('landlord.caretakers')">manage</flux:link>
                </div>
            </div>
        </div>
    </div>

    {{-- Unit types --}}
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <flux:heading size="lg">Unit types and prices</flux:heading>
                <flux:text class="text-sm">Each kind of room in this property with its rent, garbage fee and deposit. Rooms you add take their type's prices.</flux:text>
            </div>
            <flux:modal.trigger name="add-unit-type"><flux:button size="sm" icon="plus">Add unit type</flux:button></flux:modal.trigger>
        </div>

        @if ($types->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600">
                <flux:icon.squares-2x2 class="mx-auto size-9 text-zinc-400" />
                <flux:heading class="mt-2">Start with the kinds of rooms you have</flux:heading>
                <flux:text class="mt-1 text-sm">For example: Bedsitter at KES 8,500, 1 Bedroom at KES 15,000, 2 Bedroom at KES 22,000.</flux:text>
                <flux:modal.trigger name="add-unit-type"><flux:button icon="plus" variant="primary" class="mt-4">Add unit type</flux:button></flux:modal.trigger>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($types as $t)
                    <div class="flex flex-col rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold">{{ $t->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $t->units_count }} {{ Str::plural('room', $t->units_count) }} · {{ $t->occupied_count }} occupied · {{ $t->units_count - $t->occupied_count }} vacant</div>
                            </div>
                            <flux:dropdown align="end">
                                <flux:button size="xs" variant="ghost" icon="ellipsis-horizontal" aria-label="{{ $t->name }} actions" />
                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" onclick="openModal('edit-unit-type-{{ $t->id }}')">Edit prices</flux:menu.item>
                                    @if ($t->units_count === 0)
                                        <form method="POST" action="{{ route('landlord.unit-types.destroy', $t->id) }}" onsubmit="return confirm(@js('Remove '.$t->name.'?'))">
                                            @csrf @method('DELETE')
                                            <flux:menu.item as="button" type="submit" icon="trash" variant="danger" class="w-full">Remove type</flux:menu.item>
                                        </form>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                        <div class="mt-3 text-2xl font-bold">{{ Money::format($t->rent_cents) }}<span class="text-sm font-normal text-zinc-500"> / month</span></div>
                        <div class="mt-1 text-xs text-zinc-500">Garbage {{ Money::format($t->garbage_fee_cents) }} · Deposit {{ Money::format($t->deposit_cents) }}</div>
                        @if ($t->description)<div class="mt-1 text-xs text-zinc-500">{{ $t->description }}</div>@endif
                        <div class="mt-auto pt-4">
                            <flux:button size="sm" icon="plus" class="w-full" onclick="openModal('add-rooms', {unit_type_id: {{ $t->id }}})">Add {{ $t->name }} rooms</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Rooms, grouped by type --}}
    @foreach ($types as $t)
        @php $rooms = $byType[$t->id] ?? collect(); @endphp
        @if ($rooms->isNotEmpty())
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="flex items-center justify-between px-4 pt-4">
                    <flux:heading>{{ $t->name }} <span class="font-normal text-zinc-500">· {{ $rooms->count() }} {{ Str::plural('room', $rooms->count()) }}</span></flux:heading>
                    <flux:button size="xs" variant="ghost" icon="plus" onclick="openModal('add-rooms', {unit_type_id: {{ $t->id }}})">Add rooms</flux:button>
                </div>
                @include('properties.partials.rooms-table', ['rooms' => $rooms])
            </div>
        @endif
    @endforeach
    @if (($byType[0] ?? collect())->isNotEmpty())
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="px-4 pt-4"><flux:heading>No type yet</flux:heading><flux:text class="text-xs">Edit these rooms to give them a type.</flux:text></div>
            @include('properties.partials.rooms-table', ['rooms' => $byType[0]])
        </div>
    @endif

    @if ($units->every(fn ($u) => $u->status !== 'occupied'))
        <form method="POST" action="{{ route('landlord.properties.destroy', $property->id) }}" class="text-right" onsubmit="return confirm(@js('Delete '.$property->name.' and its rooms?'))">
            @csrf @method('DELETE')
            <flux:button type="submit" size="sm" variant="ghost" icon="trash" class="!text-red-600">Delete property</flux:button>
        </form>
    @endif
</div>

{{-- ===== Modals ===== --}}

{{-- Add a unit type --}}
<flux:modal name="add-unit-type" class="w-full max-w-lg">
    <form method="POST" action="{{ route('landlord.unit-types.store', $property->id) }}" class="flex flex-col gap-5" data-modal-form="add-unit-type">
        @csrf
        <input type="hidden" name="_modal" value="add-unit-type">
        <div>
            <flux:heading size="lg">Add a unit type</flux:heading>
            <flux:text class="mt-1">A kind of room in {{ $property->name }} and what it costs.</flux:text>
        </div>
        <div>
            <flux:input name="name" label="Type" placeholder="e.g. 1 Bedroom" list="unit-type-suggestions" :value="old('name')" required />
            <datalist id="unit-type-suggestions">
                @foreach (\App\Models\UnitType::SUGGESTIONS as $sug)<option value="{{ $sug }}">@endforeach
            </datalist>
        </div>
        <div class="grid gap-5 sm:grid-cols-3">
            <flux:input name="rent" type="number" min="0" step="1" label="Rent (KES)" placeholder="15000" :value="old('rent')" required />
            <flux:input name="garbage_fee" type="number" min="0" step="1" label="Garbage (KES)" placeholder="200" :value="old('garbage_fee')" />
            <flux:input name="deposit" type="number" min="0" step="1" label="Deposit (KES)" placeholder="Same as rent" :value="old('deposit')" />
        </div>
        <flux:input name="description" label="Note (optional)" placeholder="e.g. With balcony, top floor" :value="old('description')" />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Add type</flux:button>
        </div>
    </form>
</flux:modal>

{{-- Edit each type's prices --}}
@foreach ($types as $t)
    <flux:modal name="edit-unit-type-{{ $t->id }}" class="w-full max-w-lg">
        <form method="POST" action="{{ route('landlord.unit-types.update', $t->id) }}" class="flex flex-col gap-5" data-modal-form="edit-unit-type-{{ $t->id }}">
            @csrf @method('PUT')
            <input type="hidden" name="_modal" value="edit-unit-type-{{ $t->id }}">
            <flux:heading size="lg">Edit {{ $t->name }}</flux:heading>
            <flux:input name="name" label="Type" :value="$t->name" required />
            <div class="grid gap-5 sm:grid-cols-3">
                <flux:input name="rent" type="number" min="0" step="1" label="Rent (KES)" :value="$t->rent_cents / 100" required />
                <flux:input name="garbage_fee" type="number" min="0" step="1" label="Garbage (KES)" :value="$t->garbage_fee_cents / 100" />
                <flux:input name="deposit" type="number" min="0" step="1" label="Deposit (KES)" :value="$t->deposit_cents / 100" />
            </div>
            <flux:input name="description" label="Note (optional)" :value="$t->description" />
            <div>
                <div class="mb-2 text-sm font-medium">Apply new prices to</div>
                <div class="flex flex-col gap-2 text-sm">
                    <label class="flex items-start gap-2"><input type="radio" name="apply_to" value="vacant" checked class="mt-1 accent-zinc-800"> <span><b>Empty rooms</b> and rooms added later</span></label>
                    <label class="flex items-start gap-2"><input type="radio" name="apply_to" value="all" class="mt-1 accent-zinc-800"> <span><b>All {{ $t->units_count }} rooms</b>, including current tenants (new rent from their next invoice)</span></label>
                    <label class="flex items-start gap-2"><input type="radio" name="apply_to" value="new" class="mt-1 accent-zinc-800"> <span>Only rooms added from now on</span></label>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Save prices</flux:button>
            </div>
        </form>
    </flux:modal>
@endforeach

{{-- Add rooms under a type --}}
<flux:modal name="add-rooms" class="w-full max-w-lg">
    @if ($types->isEmpty())
        <div class="flex flex-col gap-4">
            <flux:heading size="lg">Add a unit type first</flux:heading>
            <flux:text>Rooms take their prices from their type, e.g. Bedsitter or 1 Bedroom.</flux:text>
            <div class="flex justify-end"><flux:button variant="primary" onclick="Flux.modal('add-rooms').close(); openModal('add-unit-type')">Add unit type</flux:button></div>
        </div>
    @else
        <form method="POST" action="{{ route('landlord.units.store', $property->id) }}" class="flex flex-col gap-5" data-modal-form="add-rooms"
              x-data="{ types: @js($types->mapWithKeys(fn ($t) => [$t->id => ['rent' => Money::format($t->rent_cents), 'garbage' => Money::format($t->garbage_fee_cents), 'deposit' => Money::format($t->deposit_cents)]])), type: @js((string) old('unit_type_id', session('openAddRooms', $types->first()->id))) }">
            @csrf
            <input type="hidden" name="_modal" value="add-rooms">
            <div>
                <flux:heading size="lg">Add rooms to {{ $property->name }}</flux:heading>
                <flux:text class="mt-1">Give each room its label. Add one, or many at once with a range.</flux:text>
            </div>

            <div>
                <label for="add_rooms_type" class="mb-2 block text-sm font-medium">Unit type</label>
                <select id="add_rooms_type" name="unit_type_id" x-model="type" class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
                    @foreach ($types as $t)
                        <option value="{{ $t->id }}">{{ $t->name }} · {{ Money::format($t->rent_cents) }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-zinc-500" x-show="types[type]">
                    Each room: rent <span x-text="types[type]?.rent"></span>, garbage <span x-text="types[type]?.garbage"></span>, deposit <span x-text="types[type]?.deposit"></span>.
                </p>
            </div>

            <flux:input name="labels" label="Room labels" placeholder="A4   or   A1-A6, B1-B6   or   101-120" :value="old('labels')"
                        description="Use a dash for a range and commas between groups." required />
            <flux:input name="floor" label="Floor (optional)" placeholder="Ground, 1, 2…" :value="old('floor')" />

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Add rooms</flux:button>
            </div>
        </form>
    @endif
</flux:modal>

@if (session('openAddRooms'))
    <script>document.addEventListener('DOMContentLoaded', () => setTimeout(() => openModal('add-rooms', {unit_type_id: {{ (int) session('openAddRooms') }}}), 80));</script>
@endif

@include('modals.move-in')
@endsection
