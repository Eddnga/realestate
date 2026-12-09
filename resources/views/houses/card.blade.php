@php use App\Support\Money; $ph = $u->photos->first(); @endphp
<a href="{{ $u->listingUrl() }}" class="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/70 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-slate-200">
    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
        @if ($ph)
            <img src="{{ $ph->url() }}" alt="{{ $u->type_name }} in {{ $u->property->area?->name }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="flex size-full items-center justify-center text-slate-300">
                <svg class="size-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 21V9l8-6 8 6v12"/><path d="M10 21v-6h4v6"/></svg>
            </div>
        @endif
        <div class="absolute top-3 left-3 flex gap-1.5">
            @if ($u->available_from)
                <span class="rounded-full bg-amber-400 px-2.5 py-1 text-xs font-semibold text-amber-950">From {{ $u->available_from->format('j M') }}</span>
            @else
                <span class="rounded-full bg-emerald-500 px-2.5 py-1 text-xs font-semibold text-white">Empty now</span>
            @endif
            @if ($u->is_featured)<span class="rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-slate-800">★ Featured</span>@endif
        </div>
        <button type="button" x-data="{ on: rdSaved.has(@js($u->listing_key)) }" x-on:rd-saved.window="on = rdSaved.has(@js($u->listing_key))"
            x-on:click.prevent.stop="on = rdSaved.toggle(@js($u->listing_key))" :aria-pressed="on" aria-label="Save this house"
            class="absolute top-3 right-3 flex size-9 items-center justify-center rounded-full bg-white/90 shadow transition active:scale-90">
            <svg class="size-5 transition" :class="on ? 'fill-rose-500 text-rose-500' : 'fill-none text-slate-700'" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
        </button>
        @if ($u->photos->count() > 1)<span class="absolute right-3 bottom-3 rounded-full bg-black/55 px-2 py-0.5 text-xs text-white">{{ $u->photos->count() }} photos</span>@endif
    </div>
    <div class="flex flex-1 flex-col gap-1 p-4">
        <div class="flex items-start justify-between gap-3">
            <div class="font-semibold text-slate-900">{{ $u->type_name }}</div>
            <div class="shrink-0 text-right font-bold text-[var(--h-blue)]">{{ Money::format($u->rent_cents) }}<span class="text-xs font-normal text-slate-400">/mo</span></div>
        </div>
        <div class="flex items-center gap-1 text-sm text-slate-500">
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>
            {{ $u->property->area?->label() }}@if (isset($u->km) && $u->km !== null) · {{ $u->km }} km away @endif
        </div>
        <div class="mt-auto pt-2 text-xs text-slate-400">{{ $u->property->name }} · listed {{ ($u->listed_since ?? now())->diffForHumans() }}</div>
    </div>
</a>
