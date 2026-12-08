@extends('layouts.app')
@section('title', 'Properties · RentDesk')

@php use App\Support\Money; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Properties</flux:heading>
            <flux:text>{{ $properties->count() }} {{ Str::plural('property', $properties->count()) }} · {{ $properties->sum('units_count') }} units</flux:text>
        </div>
        <flux:modal.trigger name="add-property"><flux:button icon="plus" variant="primary">Add property</flux:button></flux:modal.trigger>
    </div>

    <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($properties as $p)
            @php $occ = $p->units_count ? (int) round($p->occupied_count / $p->units_count * 100) : 0; @endphp
            <a href="{{ route('landlord.properties.show', $p->id) }}" class="group overflow-hidden rounded-xl border border-zinc-200 transition hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500">
                <div class="h-36 overflow-hidden">
                    @if ($p->photo_path)
                        <img src="{{ asset('storage/'.$p->photo_path) }}" alt="{{ $p->name }}" class="h-full w-full object-cover transition group-hover:scale-[1.02]">
                    @else
                        <x-building-art />
                    @endif
                </div>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <flux:heading size="lg">{{ $p->name }}</flux:heading>
                            <flux:text class="text-xs">{{ $p->location ?: 'No location set' }} · code {{ $p->code_prefix }}</flux:text>
                        </div>
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-zinc-200 text-zinc-500 dark:border-zinc-700"><flux:icon.arrow-up-right variant="micro" /></span>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2 text-sm">
                        <div><div class="text-xl font-bold">{{ $p->units_count }}</div><div class="text-xs text-zinc-500">Units</div></div>
                        <div><div class="text-xl font-bold">{{ $p->units_count - $p->occupied_count }}</div><div class="text-xs text-zinc-500">Vacant</div></div>
                        <div><div class="text-xl font-bold whitespace-nowrap">{{ Money::format((int) ($owing[$p->id] ?? 0)) }}</div><div class="text-xs text-zinc-500">Owing</div></div>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full bg-accent" style="width: {{ $occ }}%"></div></div>
                    <div class="mt-1 flex justify-between text-xs text-zinc-500">
                        <span>Occupied {{ $occ }}%</span>
                        <span>{{ $p->caretakers->pluck('name')->join(', ') ?: 'No caretaker' }}</span>
                    </div>
                </div>
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center md:col-span-2 xl:col-span-3 dark:border-zinc-600">
                <flux:icon.building-office-2 class="mx-auto size-10 text-zinc-400" />
                <flux:heading size="lg" class="mt-3">Add your first property</flux:heading>
                <flux:text class="mt-1">A building, a plot of bedsitters or a row of shops. You'll add its units next.</flux:text>
                <flux:modal.trigger name="add-property"><flux:button icon="plus" variant="primary" class="mt-4">Add property</flux:button></flux:modal.trigger>
            </div>
        @endforelse
    </div>
</div>
@include('modals.add-property')
@endsection
