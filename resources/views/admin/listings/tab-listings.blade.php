@php use App\Support\Money; @endphp
<form method="GET" class="flex flex-wrap items-end gap-3">
    <input type="hidden" name="tab" value="listings">
    <flux:select name="status" label="Show" class="w-48">
        @foreach (['all' => 'All empty houses', 'live' => 'Live now', 'not_public' => 'Not public', 'pending' => 'Not approved', 'flagged' => 'Quality flags', 'hidden' => 'Hidden by you'] as $k => $l)
            <flux:select.option :value="$k" :selected="$filters['status'] === $k">{{ $l }}</flux:select.option>
        @endforeach
    </flux:select>
    <flux:select name="area" label="Area" class="w-48">
        <flux:select.option value="">All areas</flux:select.option>
        @foreach ($areas as $a)<flux:select.option :value="$a->id" :selected="(string) ($filters['area'] ?? '') === (string) $a->id">{{ $a->label() }}</flux:select.option>@endforeach
    </flux:select>
    <flux:select name="account" label="Landlord" class="w-52">
        <flux:select.option value="">All landlords</flux:select.option>
        @foreach ($accounts as $a)<flux:select.option :value="$a->id" :selected="(string) ($filters['account'] ?? '') === (string) $a->id">{{ $a->name }}</flux:select.option>@endforeach
    </flux:select>
    <flux:input name="q" label="Search" icon="magnifying-glass" placeholder="House or property" :value="$filters['q'] ?? ''" class="w-52" />
    <flux:button type="submit">Filter</flux:button>
</form>

<div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
            <tr><th class="px-4 py-3">House</th><th class="px-3 py-3">Landlord</th><th class="px-3 py-3">Area</th><th class="px-3 py-3 text-right">Rent</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Quality</th><th class="px-3 py-3 text-right">Requests</th><th class="px-4 py-3 text-right">Actions</th></tr>
        </thead>
        <tbody>
        @forelse ($units as $u)
            @php
                $p = $u->property; $live = isset($publicIds[$u->id]);
                $flags = array_filter(['photos' => ! $p->listing_photos_count, 'pin' => ! $p->lat, 'area' => ! $p->area_id, 'directions' => ! $p->directions]);
            @endphp
            <tr class="border-t border-zinc-200 align-top dark:border-zinc-700">
                <td class="px-4 py-3">
                    <div class="font-medium">{{ $u->code }} @if ($u->featured_until?->isFuture())<span class="text-amber-500" title="Featured until {{ $u->featured_until->format('j M') }}">★</span>@endif</div>
                    <div class="text-xs text-zinc-500">{{ $u->unitType?->name ?? $u->type }} · {{ $p->name }}</div>
                    <div class="text-xs text-zinc-400">{{ $u->listed_since ? 'Empty '.$u->listed_since->diffForHumans(null, true) : '' }}</div>
                </td>
                <td class="px-3 py-3">{{ $u->account?->name }}<div class="text-xs text-zinc-500">{{ $u->account?->status }}</div></td>
                <td class="px-3 py-3">{{ $p->area?->name ?? '—' }}@if ($p->area && ! $p->area->is_live)<div class="text-xs text-amber-600">area closed</div>@endif</td>
                <td class="px-3 py-3 text-right">{{ Money::format($u->rent_cents) }}</td>
                <td class="px-3 py-3">
                    @if ($u->admin_hidden_at)<span class="font-medium text-red-600">Hidden</span><div class="text-xs text-zinc-500">{{ $u->admin_hidden_reason }}</div>
                    @elseif ($p->admin_hidden_at)<span class="font-medium text-red-600">Property hidden</span><div class="text-xs text-zinc-500">{{ $p->admin_hidden_reason }}</div>
                    @elseif ($live)<a href="{{ $u->listingUrl() }}" target="_blank" class="font-medium text-green-700 hover:underline dark:text-green-400">● Live</a>
                    @else<span class="text-zinc-500">Not public</span>
                        <div class="text-xs text-zinc-400">{{ collect([! $p->listings_enabled ? 'landlord turned off' : null, ! $u->listing_enabled ? 'unit kept off' : null, $requiresApproval && ! $p->listing_approved_at ? 'needs approval' : null, ! in_array($u->account?->status, ['trial', 'active']) ? 'account lapsed' : null])->filter()->implode(', ') ?: 'quiet account or tenant on notice' }}</div>
                    @endif
                    @if ($reportCounts[$u->id] ?? 0)<div class="mt-1 text-xs font-semibold text-red-600">{{ $reportCounts[$u->id] }} open report(s)</div>@endif
                </td>
                <td class="px-3 py-3">
                    @forelse ($flags as $flag => $_)<span class="mr-1 mb-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">no {{ $flag }}</span>@empty<span class="text-xs text-green-700 dark:text-green-400">✓ complete</span>@endforelse
                </td>
                <td class="px-3 py-3 text-right">{{ $enquiryCounts[$u->id] ?? 0 }}</td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap justify-end gap-1">
                        @if ($u->admin_hidden_at)
                            <form method="POST" action="{{ route('admin.listings.units.show', $u->id) }}">@csrf<flux:button size="xs" type="submit">Unhide</flux:button></form>
                        @else
                            <flux:button size="xs" variant="danger" onclick="openModal('hide-unit-{{ $u->id }}')">Hide</flux:button>
                        @endif
                        @if ($requiresApproval)
                            <form method="POST" action="{{ route('admin.listings.properties.approve', $p->id) }}">@csrf<flux:button size="xs" type="submit">{{ $p->listing_approved_at ? 'Unapprove' : 'Approve' }}</flux:button></form>
                        @endif
                        <flux:button size="xs" variant="ghost" icon="ellipsis-horizontal" onclick="openModal('more-{{ $u->id }}')" aria-label="More actions" />
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-10 text-center text-zinc-500">No houses match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $units->links() }}

@foreach ($units as $u)
    @php $p = $u->property; @endphp
    <flux:modal name="hide-unit-{{ $u->id }}" class="w-full max-w-md">
        <form method="POST" action="{{ route('admin.listings.units.hide', $u->id) }}" class="flex flex-col gap-4">@csrf
            <flux:heading size="lg">Hide {{ $u->code }}</flux:heading>
            <flux:text>It comes off the public site straight away. The landlord sees the reason on their Listings page.</flux:text>
            <flux:input name="reason" label="Reason" placeholder="e.g. Photos don't match the house" required />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close><flux:button type="submit" variant="danger">Hide listing</flux:button></div>
        </form>
    </flux:modal>
    <flux:modal name="more-{{ $u->id }}" class="w-full max-w-md">
        <div class="flex flex-col gap-6">
            <flux:heading size="lg">{{ $u->code }} · {{ $p->name }}</flux:heading>
            <form method="POST" action="{{ route('admin.listings.units.feature', $u->id) }}" class="flex flex-col gap-3">@csrf
                <flux:input type="date" name="until" label="Feature at the top of its area until" :value="$u->featured_until?->isFuture() ? $u->featured_until->toDateString() : ''" description="Leave empty to stop featuring." />
                <flux:button type="submit" size="sm" icon="star">Save featuring</flux:button>
            </form>
            <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <div class="text-sm font-medium">Whole property ({{ $p->name }})</div>
                @if ($p->admin_hidden_at)
                    <form method="POST" action="{{ route('admin.listings.properties.show', $p->id) }}" class="mt-2">@csrf<flux:button type="submit" size="sm">Unhide the property</flux:button></form>
                @else
                    <form method="POST" action="{{ route('admin.listings.properties.hide', $p->id) }}" class="mt-2 flex flex-col gap-2">@csrf
                        <flux:input name="reason" placeholder="Reason, e.g. Location is wrong" required />
                        <flux:button type="submit" size="sm" variant="danger">Hide every listing in {{ $p->name }}</flux:button>
                    </form>
                @endif
            </div>
            @if ($p->directionsUrl())<flux:link :href="$p->directionsUrl()" target="_blank" class="text-sm">Check the pin on Google Maps</flux:link>@endif
        </div>
    </flux:modal>
@endforeach
