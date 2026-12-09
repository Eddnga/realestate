@extends('layouts.houses')
@php
    use App\Support\Money;
    $title = $unit->type_name.' to rent in '.($property->area?->name ?? '');
    $photos = $unit->photos;
    // Approximate mode never sends the exact pin to the browser: only a point rounded to about 1 km.
    $lat = $property->lat ? ($exact ? $property->lat : round($property->lat, 2)) : null;
    $lng = $property->lng ? ($exact ? $property->lng : round($property->lng, 2)) : null;
    $desc = trim(($unit->unitType?->description ? $unit->unitType->description."\n\n" : '').($property->listing_description ?? ''));
@endphp
@section('title', $title.' · '.Money::format($unit->rent_cents).' · RentDesk')
@section('description', $title.' for '.Money::format($unit->rent_cents).' a month. Empty now, real photos, book a viewing.')
@section('og')
    <meta property="og:title" content="{{ $title }} · {{ Money::format($unit->rent_cents) }}/month">
    <meta property="og:description" content="{{ $unit->available_from ? 'Available from '.$unit->available_from->format('j M') : 'Empty now' }} · {{ $property->area?->label() }}">
    @if ($photos->first())<meta property="og:image" content="{{ $photos->first()->url() }}">@endif
@endsection
@push('head')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
@endpush

@section('content')
<div class="mx-auto max-w-6xl px-4 pt-6 sm:px-6">
    <a href="{{ route('houses.index', ['area' => $property->area?->slug]) }}" class="text-sm text-slate-500 hover:text-slate-800">← All houses in {{ $property->area?->name }}</a>

    {{-- Gallery --}}
    <div class="mt-4" x-data="{ i: 0, n: {{ max(1, $photos->count()) }} }">
        <div class="relative aspect-[16/9] overflow-hidden rounded-3xl bg-slate-200 sm:aspect-[21/9]">
            @forelse ($photos as $k => $ph)
                <img src="{{ $ph->url() }}" alt="{{ $ph->caption ?: $title }}" x-show="i === {{ $k }}" @if ($k) x-cloak loading="lazy" @endif class="absolute inset-0 size-full object-cover">
            @empty
                <div class="flex size-full items-center justify-center text-slate-400">Photos coming soon</div>
            @endforelse
            @if ($photos->count() > 1)
                <button type="button" x-on:click="i = (i - 1 + n) % n" class="absolute top-1/2 left-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow hover:bg-white" aria-label="Previous photo">‹</button>
                <button type="button" x-on:click="i = (i + 1) % n" class="absolute top-1/2 right-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow hover:bg-white" aria-label="Next photo">›</button>
                <span class="absolute right-4 bottom-4 rounded-full bg-black/60 px-2.5 py-1 text-xs text-white" x-text="(i + 1) + ' / ' + n"></span>
            @endif
        </div>
        @if ($photos->count() > 1)
            <div class="rd-scroll mt-3 flex gap-2 overflow-x-auto">
                @foreach ($photos as $k => $ph)
                    <button type="button" x-on:click="i = {{ $k }}" class="h-16 w-24 shrink-0 overflow-hidden rounded-lg ring-2 transition" :class="i === {{ $k }} ? 'ring-[var(--h-blue)]' : 'ring-transparent opacity-70 hover:opacity-100'">
                        <img src="{{ $ph->url() }}" alt="" loading="lazy" class="size-full object-cover">
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_380px]">
        <div class="flex flex-col gap-8">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($unit->available_from)
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Available from {{ $unit->available_from->format('j M Y') }}</span>
                    @else
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">● Empty now</span>
                    @endif
                    <span class="text-xs text-slate-400">Listed {{ ($unit->listed_since ?? now())->diffForHumans() }} · checked live</span>
                </div>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $unit->type_name }} in {{ $property->area?->name }}</h1>
                <p class="mt-1 text-slate-500">{{ $property->name }} · {{ $property->area?->label() }}</p>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200/70"><div class="text-xs text-slate-500">Rent</div><div class="mt-1 text-lg font-bold">{{ Money::format($unit->rent_cents) }}<span class="text-xs font-normal text-slate-400">/mo</span></div></div>
                <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200/70"><div class="text-xs text-slate-500">Deposit</div><div class="mt-1 text-lg font-bold">{{ Money::format($unit->deposit_display) }}</div></div>
                <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200/70"><div class="text-xs text-slate-500">Garbage</div><div class="mt-1 text-lg font-bold">{{ $unit->garbage_fee_cents ? Money::format($unit->garbage_fee_cents) : '—' }}</div></div>
            </div>

            @if ($desc)
                <div><h2 class="text-lg font-semibold">About this house</h2><p class="mt-2 whitespace-pre-line leading-relaxed text-slate-600">{{ $desc }}</p></div>
            @endif

            @if ($property->amenities)
                <div>
                    <h2 class="text-lg font-semibold">What's here</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($property->amenities as $am)<span class="rounded-full bg-white px-3 py-1.5 text-sm ring-1 ring-slate-200">✓ {{ $am }}</span>@endforeach
                    </div>
                </div>
            @endif

            <div>
                <h2 class="text-lg font-semibold">Where it is</h2>
                @if ($lat && $lng)
                    <div id="map" class="mt-3 h-72 overflow-hidden rounded-2xl ring-1 ring-slate-200"></div>
                @endif
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-600">
                        @if ($exact && $property->directions)<b>Directions:</b> {{ $property->directions }}
                        @elseif (! $exact)The landlord shares the exact gate once your viewing is confirmed. The map shows the general area.@endif
                    </p>
                    @if ($exact && $property->directionsUrl())
                        <a href="{{ $property->directionsUrl() }}" target="_blank" rel="noopener" class="inline-flex shrink-0 items-center gap-2 rounded-full bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>
                            Get directions
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Book a viewing --}}
        <aside id="book" class="scroll-mt-24 lg:sticky lg:top-24 lg:self-start" x-data="{ report: false }">
            <div class="rounded-3xl bg-white p-6 shadow-xl shadow-slate-200/70 ring-1 ring-slate-200/70">
                @if (session('enquired'))
                    <div class="text-center">
                        <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-700">✓</div>
                        <h2 class="mt-3 text-lg font-semibold">Request sent</h2>
                        <p class="mt-1 text-sm text-slate-500">The caretaker or landlord has your number and will call you to arrange the viewing.</p>
                    </div>
                @else
                    <h2 class="text-lg font-semibold">Book a viewing</h2>
                    <p class="mt-1 text-sm text-slate-500">Free. The caretaker or landlord calls you back.</p>
                    <form method="POST" action="{{ route('houses.enquire', $unit->listing_key) }}" class="mt-5 flex flex-col gap-5">
                        @csrf
                        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                        <x-auth.input name="name" label="Your name" autocomplete="name" required />
                        <x-auth.input name="phone" label="Phone number" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345 678" required />
                        <x-auth.input name="preferred_date" label="When would you like to view?" type="date" min="{{ now()->toDateString() }}" />
                        <x-auth.input name="message" label="Message (optional)" placeholder="e.g. Is parking available?" />
                        <button type="submit" class="w-full rounded-xl bg-[var(--h-blue)] py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 hover:bg-[var(--h-blue-dark)]">Request a viewing</button>
                    </form>
                @endif
            </div>

            <div class="mt-3 text-center text-xs text-slate-400">
                @if (session('reported'))
                    Thanks, we'll check this listing.
                @else
                    <button type="button" class="underline hover:text-slate-600" x-on:click="report = ! report">Something wrong with this listing?</button>
                @endif
            </div>
            <form x-show="report" x-cloak x-transition method="POST" action="{{ route('houses.report', $unit->listing_key) }}" class="mt-3 flex flex-col gap-3 rounded-2xl bg-white p-4 text-sm ring-1 ring-slate-200">
                @csrf
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                <label class="font-medium">What's wrong?
                    <select name="reason" class="mt-1 w-full rounded-lg border-slate-200 text-sm" required>
                        @foreach ($reasons as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                </label>
                <textarea name="details" rows="2" maxlength="1000" placeholder="Anything else we should know (optional)" class="rounded-lg border-slate-200 text-sm"></textarea>
                <button type="submit" class="rounded-lg bg-slate-900 py-2 font-medium text-white hover:bg-slate-700">Report listing</button>
            </form>
        </aside>
    </div>

    @if ($similar->isNotEmpty())
        <div class="mt-14">
            <h2 class="text-lg font-semibold">More empty houses nearby</h2>
            <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($similar as $u)@include('houses.card', ['u' => $u])@endforeach
            </div>
        </div>
    @endif
</div>
@endsection

{{-- Phones: price and "Book a viewing" stay at the bottom, like an app --}}
@section('bottom-bar')
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/80 bg-white/95 px-4 pt-3 pb-[calc(.75rem+env(safe-area-inset-bottom))] shadow-[0_-8px_24px_-12px_rgba(15,23,42,.15)] backdrop-blur-lg sm:hidden"
         x-data="{ on: rdSaved.has(@js($unit->listing_key)) }">
        <div class="flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <div class="text-lg leading-tight font-bold">{{ Money::format($unit->rent_cents) }}<span class="text-xs font-normal text-slate-400">/month</span></div>
                <div class="truncate text-xs {{ $unit->available_from ? 'text-amber-700' : 'text-emerald-700' }}">{{ $unit->available_from ? 'Available from '.$unit->available_from->format('j M') : '● Empty now' }} · {{ $property->area?->name }}</div>
            </div>
            <button type="button" x-on:click="on = rdSaved.toggle(@js($unit->listing_key))" :aria-pressed="on" aria-label="Save this house"
                class="flex size-12 shrink-0 items-center justify-center rounded-2xl ring-1 ring-slate-200 transition active:scale-90">
                <svg class="size-6" :class="on ? 'fill-rose-500 text-rose-500' : 'fill-none text-slate-700'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
            </button>
            @if (session('enquired'))
                <span class="rounded-2xl bg-emerald-100 px-4 py-3 text-sm font-semibold text-emerald-800">✓ Requested</span>
            @else
                <a href="#book" class="shrink-0 rounded-2xl bg-[var(--h-blue)] px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 active:scale-95">Book a viewing</a>
            @endif
        </div>
    </div>
@endsection

@if ($lat && $lng)
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (! window.L) return;
                const map = L.map('map', { scrollWheelZoom: false }).setView([{{ $lat }}, {{ $lng }}], {{ $exact ? 16 : 14 }});
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
                @if ($exact)
                    L.circleMarker([{{ $lat }}, {{ $lng }}], { radius: 11, color: '#fff', weight: 3, fillColor: '#1a7cf2', fillOpacity: 1 }).addTo(map);
                @else
                    L.circle([{{ $lat }}, {{ $lng }}], { radius: 700, color: '#1a7cf2', weight: 1, fillOpacity: .15 }).addTo(map);
                @endif
            });
        </script>
    @endpush
@endif
