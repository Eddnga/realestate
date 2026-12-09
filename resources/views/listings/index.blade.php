@extends('layouts.app')
@section('title', 'Listings · RentDesk')
@php use App\Support\Money; @endphp

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Listings</flux:heading>
            <flux:text>Your empty houses show on <flux:link :href="route('houses.index')" target="_blank">RentDesk Houses</flux:link> automatically, and disappear the moment someone moves in. Add photos and the map pin so house hunters can find them.</flux:text>
        </div>
        <flux:button :href="route('enquiries.index')" icon="chat-bubble-left-right">Viewing requests @if ($newEnquiries)<flux:badge size="sm" color="blue" class="ml-1">{{ $newEnquiries }} new</flux:badge>@endif</flux:button>
    </div>

    @forelse ($cards as $c)
        @php $p = $c['property']; $st = $c['status']; @endphp
        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5">
                <div class="flex items-start gap-4">
                    <div class="size-16 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                        @if ($p->listingPhotos->first())<img src="{{ $p->listingPhotos->first()->url() }}" alt="" class="size-full object-cover">@endif
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading size="lg">{{ $p->name }}</flux:heading>
                            <flux:badge size="sm" :color="match ($st['state']) { 'live' => 'green', 'hidden_admin' => 'red', 'pending', 'area' => 'amber', default => 'zinc' }">{{ $st['label'] }}</flux:badge>
                        </div>
                        <flux:text class="mt-0.5">{{ $p->area?->label() ?? 'No area chosen' }} · {{ $c['public'] }} of {{ $p->units->count() }} {{ str('unit')->plural($p->units->count()) }} showing now</flux:text>
                        @if ($p->admin_hidden_at)<flux:text class="mt-1 text-red-600">Reason: {{ $p->admin_hidden_reason }}</flux:text>@endif
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <flux:button size="sm" icon="map-pin" onclick="openModal('listing-{{ $p->id }}')">Location & details</flux:button>
                    <flux:button size="sm" icon="photo" onclick="openModal('photos-{{ $p->id }}')">Photos ({{ $p->listingPhotos->count() }})</flux:button>
                </div>
            </div>

            @if ($st['problems'])
                <div class="border-t border-zinc-200 bg-amber-50/60 px-5 py-3 dark:border-zinc-700 dark:bg-amber-900/10">
                    <div class="text-sm font-medium text-amber-900 dark:text-amber-200">To get more viewings:</div>
                    <ul class="mt-1 flex flex-wrap gap-x-6 gap-y-1 text-sm text-amber-900/80 dark:text-amber-200/80">
                        @foreach ($st['problems'] as $pr)<li>• {{ $pr }}</li>@endforeach
                    </ul>
                    @if (! $c['visit'])
                        <form method="POST" action="{{ route('landlord.listings.visit', $p->id) }}" class="mt-2">@csrf
                            <button type="submit" class="text-sm font-medium text-amber-900 underline dark:text-amber-200">Or ask the RentDesk team to come and do it (setup visit, photos and map pin)</button>
                        </form>
                    @else
                        <div class="mt-2 text-sm text-amber-900 dark:text-amber-200">Setup visit {{ $c['visit']->status }}{{ $c['visit']->scheduled_for ? ' for '.$c['visit']->scheduled_for->format('D j M') : '' }}.</div>
                    @endif
                </div>
            @endif

            <table class="w-full border-t border-zinc-200 text-sm dark:border-zinc-700">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                    <tr><th class="px-5 py-2">House</th><th class="px-3 py-2">Type</th><th class="px-3 py-2 text-right">Rent</th><th class="px-3 py-2">On the site</th><th class="px-3 py-2 text-right">Requests</th><th class="px-5 py-2 text-right">Show when empty</th></tr>
                </thead>
                <tbody>
                @foreach ($c['units'] as $row)
                    @php $u = $row['unit']; @endphp
                    <tr class="border-t border-zinc-100 dark:border-zinc-800">
                        <td class="px-5 py-2 font-medium">{{ $u->code }}</td>
                        <td class="px-3 py-2">{{ $u->unitType?->name ?? $u->type }}</td>
                        <td class="px-3 py-2 text-right">{{ Money::format($u->rent_cents) }}</td>
                        <td class="px-3 py-2">
                            @if ($u->admin_hidden_at) <span class="text-red-600">Hidden by RentDesk</span> <span class="text-xs text-zinc-500">{{ $u->admin_hidden_reason }}</span>
                            @elseif ($row['public']) <a href="{{ $u->listingUrl() }}" target="_blank" class="font-medium text-green-700 hover:underline dark:text-green-400">● Live{{ $row['lease'] === 'notice' ? ' (tenant leaving)' : '' }}</a>
                            @elseif ($row['lease'] === 'active') <span class="text-zinc-500">Occupied</span>
                            @elseif (! $u->listing_enabled) <span class="text-zinc-500">Kept off</span>
                            @else <span class="text-zinc-500">Empty, not public yet</span> @endif
                        </td>
                        <td class="px-3 py-2 text-right">@if ($row['enquiries'])<flux:badge size="sm" color="blue">{{ $row['enquiries'] }} new</flux:badge>@else — @endif</td>
                        <td class="px-5 py-2 text-right">
                            <form method="POST" action="{{ route('landlord.listings.unit', $u->id) }}">@csrf
                                <button type="submit" role="switch" aria-checked="{{ $u->listing_enabled ? 'true' : 'false' }}" aria-label="Show {{ $u->code }} on the site when empty"
                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $u->listing_enabled ? 'bg-green-600' : 'bg-zinc-300 dark:bg-zinc-600' }}">
                                    <span class="inline-block size-5 rounded-full bg-white shadow transition {{ $u->listing_enabled ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Location & details --}}
        <flux:modal name="listing-{{ $p->id }}" class="w-full max-w-2xl">
            <form method="POST" action="{{ route('landlord.listings.update', $p->id) }}" class="flex flex-col gap-5" data-modal-form="listing-{{ $p->id }}"
                  x-data="pinPicker({{ $p->lat ?? 'null' }}, {{ $p->lng ?? 'null' }}, 'map-{{ $p->id }}')">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="listing-{{ $p->id }}">
                <flux:heading size="lg">{{ $p->name }}: location and details</flux:heading>

                <flux:switch name="listings_enabled" value="1" label="Show this property's empty houses on RentDesk Houses" :checked="$p->listings_enabled" />

                <div class="grid gap-4 sm:grid-cols-2" x-data="{ other: false }">
                    <flux:select name="area_id" label="Area (estate)" x-on:change="other = $event.target.value === 'other'">
                        <flux:select.option value="">Choose…</flux:select.option>
                        @foreach ($areas as $a)<flux:select.option :value="$a->id" :selected="$p->area_id === $a->id">{{ $a->label() }}</flux:select.option>@endforeach
                        <flux:select.option value="other">Not on the list…</flux:select.option>
                    </flux:select>
                    <div x-show="other" x-cloak class="grid grid-cols-2 gap-2">
                        <flux:input name="new_area" label="Estate" placeholder="e.g. Ruaka" />
                        <flux:input name="new_town" label="Town" placeholder="e.g. Kiambu" />
                    </div>
                </div>

                <div>
                    <div class="flex items-end justify-between gap-3">
                        <flux:label>Map pin at the gate</flux:label>
                        <flux:button type="button" size="sm" icon="map-pin" x-on:click="locate()"><span x-text="busy ? 'Finding…' : 'Use my location'">Use my location</span></flux:button>
                    </div>
                    <div id="map-{{ $p->id }}" class="mt-2 h-60 rounded-lg border border-zinc-200 dark:border-zinc-700"></div>
                    <flux:text class="mt-1 text-xs">Stand at the gate and tap "Use my location", or tap the map to move the pin.</flux:text>
                    <input type="hidden" name="lat" :value="lat ?? ''"><input type="hidden" name="lng" :value="lng ?? ''">
                    @error('lat')<div class="mt-1 text-sm text-red-600">{{ $message }}</div>@enderror
                </div>

                <flux:input name="directions" label="Landmark directions" :value="old('directions', $p->directions)" placeholder="e.g. Opposite Naivas Ruaka, second gate after the stage" />

                <flux:radio.group name="location_mode" label="Who sees the exact gate?">
                    <flux:radio value="exact" label="Everyone: show the pin and a Get directions button" :checked="$p->location_mode !== 'approximate'" />
                    <flux:radio value="approximate" label="Only after I confirm a viewing: show the general area" :checked="$p->location_mode === 'approximate'" />
                </flux:radio.group>

                <flux:textarea name="listing_description" label="About the property" rows="3" placeholder="e.g. Quiet compound, borehole water, 5 minutes to Ruaka stage">{{ old('listing_description', $p->listing_description) }}</flux:textarea>

                <div>
                    <flux:label>What's there</flux:label>
                    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach (\App\Models\Property::AMENITIES as $am)
                            <flux:checkbox name="amenities[]" :value="$am" :label="$am" :checked="in_array($am, $p->amenities ?? [])" />
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Save</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Photos --}}
        <flux:modal name="photos-{{ $p->id }}" class="w-full max-w-3xl">
            <div class="flex flex-col gap-6">
                <div>
                    <flux:heading size="lg">{{ $p->name }}: photos</flux:heading>
                    <flux:text class="mt-1">Photos of one unit type show on every empty unit of that type. Landscape photos in daylight work best.</flux:text>
                </div>
                @foreach ($p->unitTypes->map(fn ($t) => [$t->id, $t->name])->push([null, 'The property (outside, gate, shared areas)']) as [$typeId, $typeName])
                    @php $set = $p->listingPhotos->where('unit_type_id', $typeId); @endphp
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="font-medium">{{ $typeName }} <span class="text-sm font-normal text-zinc-500">({{ $set->count() }})</span></div>
                        </div>
                        <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-5">
                            @foreach ($set as $ph)
                                <div class="group relative aspect-[4/3] overflow-hidden rounded-lg bg-zinc-100">
                                    <img src="{{ $ph->url() }}" alt="" class="size-full object-cover">
                                    @if ($loop->first)<span class="absolute top-1 left-1 rounded bg-black/60 px-1.5 text-[10px] text-white">Cover</span>@endif
                                    <div class="absolute inset-x-0 bottom-0 flex justify-between bg-gradient-to-t from-black/70 to-transparent p-1 opacity-0 transition group-hover:opacity-100">
                                        @unless ($loop->first)
                                            <form method="POST" action="{{ route('landlord.listings.photos.cover', $ph->id) }}">@csrf<button class="text-[11px] text-white underline">Make cover</button></form>
                                        @endunless
                                        <form method="POST" action="{{ route('landlord.listings.photos.destroy', $ph->id) }}" onsubmit="return confirm('Remove this photo?')">@csrf @method('DELETE')<button class="ml-auto text-[11px] text-white underline">Remove</button></form>
                                    </div>
                                </div>
                            @endforeach
                            <form method="POST" action="{{ route('landlord.listings.photos', $p->id) }}" enctype="multipart/form-data"
                                  class="flex aspect-[4/3] cursor-pointer items-center justify-center rounded-lg border-2 border-dashed border-zinc-300 text-center text-xs text-zinc-500 hover:border-zinc-400 dark:border-zinc-600">
                                @csrf <input type="hidden" name="unit_type_id" value="{{ $typeId }}"><input type="hidden" name="_modal" value="photos-{{ $p->id }}">
                                <label class="flex size-full cursor-pointer flex-col items-center justify-center gap-1">
                                    <span class="text-xl">＋</span>Add photos
                                    <input type="file" name="photos[]" accept="image/*" multiple class="hidden" onchange="this.form.submit()">
                                </label>
                            </form>
                        </div>
                    </div>
                @endforeach
                @error('photos')<div class="text-sm text-red-600">{{ $message }}</div>@enderror
                @error('photos.*')<div class="text-sm text-red-600">{{ $message }}</div>@enderror
            </div>
        </flux:modal>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600"><flux:text>Add a property first.</flux:text></div>
    @endforelse
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
    // Map pin picker for the "Location & details" modal. Nairobi when no pin yet.
    window.pinPicker = (lat, lng, el) => ({
        lat, lng, busy: false, map: null, marker: null,
        init() {
            if (this.map || ! window.L) return;
            const box = document.getElementById(el); if (! box) return;
            const start = this.lat ? [this.lat, this.lng] : [-1.2864, 36.8172];
            this.map = L.map(box).setView(start, this.lat ? 17 : 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(this.map);
            if (this.lat) this.place(this.lat, this.lng);
            this.map.on('click', (e) => this.place(e.latlng.lat, e.latlng.lng));
            // Leaflet needs a size refresh once the modal is open
            new ResizeObserver(() => this.map.invalidateSize()).observe(box);
        },
        place(a, b) {
            this.lat = +a.toFixed(7); this.lng = +b.toFixed(7);
            if (this.marker) this.marker.setLatLng([a, b]);
            else this.marker = L.marker([a, b], { draggable: true }).addTo(this.map).on('dragend', (e) => { const p = e.target.getLatLng(); this.place(p.lat, p.lng); });
        },
        locate() {
            if (! navigator.geolocation) return alert('This device cannot share its location.');
            this.busy = true;
            navigator.geolocation.getCurrentPosition((pos) => {
                this.busy = false; this.init(); this.place(pos.coords.latitude, pos.coords.longitude); this.map.setView([this.lat, this.lng], 18);
            }, () => { this.busy = false; alert('Could not get your location. Allow location access and try again.'); }, { enableHighAccuracy: true, timeout: 15000 });
        },
    });
</script>
@endsection
