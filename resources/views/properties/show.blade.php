@extends('layouts.app')
@section('title', $property->name.' · RentDesk')

@php
    use App\Support\Money;
    $statusChip = [
        'occupied' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'vacant' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200',
        'reserved' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
        'under_repair' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
    ];
    $occupied = $units->where('status', 'occupied')->count();
    $types = \App\Http\Controllers\Landlord\UnitController::types();
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:link :href="route('landlord.properties')" class="text-sm">← All properties</flux:link>
    </div>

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
                    <div class="flex gap-2">
                        <flux:button size="sm" icon="pencil-square" :href="route('landlord.properties.edit', $property->id)">Edit</flux:button>
                        <flux:modal.trigger name="add-units">
                            <flux:button size="sm" icon="plus" variant="primary">Add units</flux:button>
                        </flux:modal.trigger>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div><div class="text-2xl font-bold">{{ $units->count() }}</div><div class="text-xs text-zinc-500">Units</div></div>
                    <div><div class="text-2xl font-bold">{{ $occupied }}</div><div class="text-xs text-zinc-500">Occupied</div></div>
                    <div><div class="text-2xl font-bold">{{ $units->count() - $occupied }}</div><div class="text-xs text-zinc-500">Vacant</div></div>
                    <div><div class="text-2xl font-bold whitespace-nowrap">{{ $property->water_rate_cents ? Money::format($property->water_rate_cents) : '—' }}</div><div class="text-xs text-zinc-500">Water per unit</div></div>
                </div>
                <div class="text-sm text-zinc-500">
                    Caretaker{{ $property->caretakers->count() === 1 ? '' : 's' }}:
                    {{ $property->caretakers->pluck('name')->join(', ') ?: 'none yet' }} ·
                    <flux:link :href="route('landlord.caretakers')">manage</flux:link>
                </div>
            </div>
        </div>
    </div>

    {{-- Units --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="flex items-center justify-between px-4 pt-4">
            <flux:heading size="lg">Units</flux:heading>
            <flux:text class="text-xs">Paybill account number = unit code</flux:text>
        </div>
        <table class="mt-2 w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3">Unit</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Tenant</th>
                    <th class="px-4 py-3 text-right">Rent</th>
                    <th class="px-4 py-3 text-right">Garbage</th>
                    <th class="px-4 py-3 text-right">Balance</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($units as $u)
                    @php $lease = $u->activeLease; $bal = $lease ? (int) ($balances[$lease->id] ?? 0) : 0; @endphp
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3"><div class="font-semibold">{{ $u->code }}</div>@if ($u->floor)<div class="text-xs text-zinc-500">Floor {{ $u->floor }}</div>@endif</td>
                        <td class="px-4 py-3">{{ $u->type }}</td>
                        <td class="px-4 py-3">
                            @if ($lease)
                                <a href="{{ route('tenants.show', $lease->tenant_id) }}" class="flex items-center gap-2 hover:underline">
                                    <flux:avatar size="xs" :name="$lease->tenant->user->name" :initials="$lease->tenant->user->initials()" />
                                    <span class="whitespace-nowrap">{{ $lease->tenant->user->name }}</span>
                                </a>
                            @else
                                <a href="{{ route('tenants.create', ['unit' => $u->id]) }}" class="text-sm font-medium underline">Move in tenant</a>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($lease?->rent_cents ?? $u->rent_cents) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($u->garbage_fee_cents) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap {{ $bal ? 'font-semibold text-red-600 dark:text-red-400' : 'text-zinc-500' }}">{{ $lease ? Money::format($bal) : '' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {{ $statusChip[$u->status] ?? $statusChip['vacant'] }}">{{ ucfirst(str_replace('_', ' ', $u->status)) }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <flux:dropdown align="end">
                                <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Unit actions" />
                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" :href="route('units.edit', $u->id)">Edit unit</flux:menu.item>
                                    @if ($lease)
                                        <flux:menu.item icon="user" :href="route('tenants.show', $lease->tenant_id)">Tenant & move-out</flux:menu.item>
                                    @else
                                        <flux:menu.item icon="user-plus" :href="route('tenants.create', ['unit' => $u->id])">Move in tenant</flux:menu.item>
                                        <form method="POST" action="{{ route('units.destroy', $u->id) }}" onsubmit="return confirm(@js('Delete unit '.$u->code.'?'))">
                                            @csrf @method('DELETE')
                                            <flux:menu.item as="button" type="submit" icon="trash" variant="danger" class="w-full">Delete unit</flux:menu.item>
                                        </form>
                                    @endif
                                </flux:menu>
                            </flux:dropdown>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center">
                        <flux:text>No units yet.</flux:text>
                        <flux:modal.trigger name="add-units"><flux:button icon="plus" variant="primary" class="mt-3">Add units</flux:button></flux:modal.trigger>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($units->isEmpty() || $units->every(fn ($u) => $u->status !== 'occupied'))
        <form method="POST" action="{{ route('landlord.properties.destroy', $property->id) }}" class="text-right" onsubmit="return confirm(@js('Delete '.$property->name.' and its units?'))">
            @csrf @method('DELETE')
            <flux:button type="submit" size="sm" variant="ghost" icon="trash" class="!text-red-600">Delete property</flux:button>
        </form>
    @endif
</div>

{{-- Add one or many units --}}
<flux:modal name="add-units" class="w-full max-w-lg">
    <form method="POST" action="{{ route('units.store', $property->id) }}" class="flex flex-col gap-5">
        @csrf
        <div>
            <flux:heading size="lg">Add units to {{ $property->name }}</flux:heading>
            <flux:text class="mt-1">Add one unit, or many with the same rent at once.</flux:text>
        </div>

        <flux:input name="labels" label="Unit number(s)" placeholder="A4   or   A1-A6, B1-B6   or   101-120" :value="old('labels')"
                    description="Use a dash for a range and commas between groups." required />

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:select name="type" label="Type">
                @foreach ($types as $t)
                    <flux:select.option :value="$t" :selected="old('type', '1BR') === $t">{{ $t }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input name="floor" label="Floor (optional)" placeholder="Ground, 1, 2…" :value="old('floor')" />
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <flux:input name="rent" type="number" min="0" step="1" label="Rent (KES)" placeholder="15000" :value="old('rent')" required />
            <flux:input name="garbage_fee" type="number" min="0" step="1" label="Garbage (KES)" placeholder="200" :value="old('garbage_fee')" />
            <flux:input name="deposit" type="number" min="0" step="1" label="Deposit (KES)" placeholder="Same as rent" :value="old('deposit')" />
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Add units</flux:button>
        </div>
    </form>
</flux:modal>

{{-- Re-open the form if it came back with errors --}}
@if ($errors->has('labels') || $errors->has('rent'))
    <script>document.addEventListener('DOMContentLoaded', () => setTimeout(() => window.Flux?.modal('add-units').show(), 50));</script>
@endif
@endsection
