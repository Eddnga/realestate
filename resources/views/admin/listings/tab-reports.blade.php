<flux:text>House hunters use "Something wrong with this listing?" on a house page. Check each one: hiding a listing tells the landlord why.</flux:text>
<div class="flex flex-col gap-3">
    @forelse ($reports as $r)
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border p-4 {{ $r->status === 'open' ? 'border-red-200 bg-red-50/40 dark:border-red-900/50 dark:bg-red-900/10' : 'border-zinc-200 dark:border-zinc-700' }}">
            <div>
                <div class="font-semibold">{{ $reasons[$r->reason] ?? $r->reason }}</div>
                <div class="text-sm text-zinc-600 dark:text-zinc-300">{{ $r->unit?->code }} · {{ $r->unit?->property?->name }} · {{ $r->account?->name }}</div>
                @if ($r->details)<div class="mt-1 text-sm italic">"{{ $r->details }}"</div>@endif
                <div class="mt-1 text-xs text-zinc-500">{{ $r->created_at->diffForHumans() }}@if ($r->phone) · reporter {{ \App\Support\Phone::display($r->phone) }}@endif @if ($r->status !== 'open') · {{ $r->status }} {{ $r->resolved_at?->diffForHumans() }}@endif</div>
            </div>
            <div class="flex flex-wrap gap-1">
                @if ($r->unit)<flux:button size="xs" :href="$r->unit->listingUrl()" target="_blank">View listing</flux:button>@endif
                @if ($r->status === 'open')
                    @foreach (['hide' => 'Hide listing', 'resolved' => 'Resolved', 'dismissed' => 'Dismiss'] as $k => $l)
                        <form method="POST" action="{{ route('admin.listings.reports.resolve', $r->id) }}">@csrf<input type="hidden" name="outcome" value="{{ $k }}">
                            <flux:button size="xs" type="submit" :variant="$k === 'hide' ? 'danger' : 'ghost'">{{ $l }}</flux:button>
                        </form>
                    @endforeach
                @endif
            </div>
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600"><flux:text>No reports. Good sign.</flux:text></div>
    @endforelse
</div>
{{ $reports->links() }}
