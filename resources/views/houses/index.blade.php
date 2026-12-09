@extends('layouts.houses')
@section('title', ($area ? 'Empty houses to rent in '.$area->name : 'Empty houses to rent').' · RentDesk')

@section('content')
<section class="rd-band text-white">
    <div class="mx-auto max-w-6xl px-4 pt-10 pb-24 sm:px-6 sm:pt-14">
        <h1 class="max-w-2xl text-4xl leading-tight font-light tracking-tight sm:text-5xl">
            Houses that are <span class="font-semibold">actually empty</span>{{ $area ? ' in '.$area->name : '' }}.
        </h1>
        <p class="mt-3 max-w-xl text-white/80">No more viewing houses that were taken last month. Every listing comes live from the landlord's records, with real photos and the exact location.</p>
    </div>
</section>

<div class="mx-auto -mt-14 max-w-6xl px-4 sm:px-6">
    <form method="GET" x-data="{ locating: false }" class="grid gap-3 rounded-2xl bg-white p-4 shadow-xl shadow-slate-300/40 ring-1 ring-slate-200/70 sm:grid-cols-[1.4fr_1fr_1fr_auto] sm:items-end">
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Area</span>
            <select name="area" class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-[var(--h-blue)] focus:ring-[var(--h-blue)]">
                <option value="">All areas</option>
                @foreach ($areas as $a)<option value="{{ $a->slug }}" @selected($area?->id === $a->id)>{{ $a->label() }}</option>@endforeach
            </select>
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Type</span>
            <select name="type" class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-[var(--h-blue)] focus:ring-[var(--h-blue)]">
                <option value="">Any type</option>
                @foreach ($types as $t)<option value="{{ $t }}" @selected(($filters['type'] ?? '') === $t)>{{ $t }}</option>@endforeach
            </select>
        </label>
        <label class="block">
            <span class="text-xs font-medium text-slate-500">Max rent (KES)</span>
            <input type="number" name="max" min="0" step="500" value="{{ $filters['max'] ?? '' }}" placeholder="Any" class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-[var(--h-blue)] focus:ring-[var(--h-blue)]">
        </label>
        <input type="hidden" name="lat" value="{{ $filters['lat'] ?? '' }}"><input type="hidden" name="lng" value="{{ $filters['lng'] ?? '' }}">
        <button type="submit" class="rounded-lg bg-[var(--h-blue)] px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-500/25 hover:bg-[var(--h-blue-dark)]">Search</button>
        <div class="flex flex-wrap items-center gap-2 text-sm sm:col-span-4">
            <span class="text-slate-500">Sort:</span>
            @foreach (['new' => 'Newest', 'cheap' => 'Cheapest'] as $k => $l)
                <a href="{{ request()->fullUrlWithQuery(['sort' => $k]) }}" class="rounded-full px-3 py-1 {{ $filters['sort'] === $k ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $l }}</a>
            @endforeach
            <button type="button" class="rounded-full px-3 py-1 {{ $filters['sort'] === 'near' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                x-on:click="if (! navigator.geolocation) return; locating = true; navigator.geolocation.getCurrentPosition(p => { const u = new URL(location.href); u.searchParams.set('lat', p.coords.latitude.toFixed(5)); u.searchParams.set('lng', p.coords.longitude.toFixed(5)); u.searchParams.set('sort', 'near'); location.href = u; }, () => { locating = false; alert('We could not get your location.'); })"
                x-text="locating ? 'Finding you…' : 'Near me'">Near me</button>
        </div>
    </form>

    <div class="mt-8 flex items-baseline justify-between">
        @if ($savedMode)
            <h2 class="text-lg font-semibold">Saved houses <span class="font-normal text-slate-400">({{ $units->count() }} still empty)</span></h2>
        @else
            <h2 class="text-lg font-semibold">{{ $units->count() }} {{ str('house')->plural($units->count()) }} empty {{ $area ? 'in '.$area->name : 'right now' }}</h2>
        @endif
        @if (array_filter(\Illuminate\Support\Arr::except($filters, ['sort'])))<a href="{{ route('houses.index') }}" class="text-sm text-[var(--h-blue)] hover:underline">Clear filters</a>@endif
    </div>

    @if ($units->isEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
            @if ($savedMode)
                <p class="font-medium">No saved houses.</p>
                <p class="mt-1 text-sm text-slate-500">Tap the ♥ on a house to save it here. Saved houses that get taken disappear automatically.</p>
            @else
                <p class="font-medium">No empty houses match that right now.</p>
                <p class="mt-1 text-sm text-slate-500">Houses appear here the moment they become free. Try another area or a higher budget.</p>
            @endif
        </div>
    @else
        <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($units as $u)@include('houses.card', ['u' => $u])@endforeach
        </div>
    @endif
</div>
@endsection
