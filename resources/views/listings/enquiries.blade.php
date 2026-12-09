@extends('layouts.app')
@section('title', 'Viewing requests · RentDesk')

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Viewing requests</flux:heading>
        <flux:text>House hunters who asked to view an empty house. Call them back quickly: the first landlord to answer usually gets the tenant.</flux:text>
    </div>

    <div class="flex flex-wrap gap-1">
        @foreach (['open' => 'Open', 'new' => 'New', 'viewing' => 'Viewing booked', 'closed' => 'Closed', 'all' => 'All'] as $k => $l)
            <a href="{{ route('enquiries.index', ['status' => $k]) }}" class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $status === $k ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">{{ $l }}</a>
        @endforeach
    </div>

    <div class="flex flex-col gap-3">
        @forelse ($enquiries as $e)
            <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $e->name }}</span>
                        <flux:badge size="sm" :color="['new' => 'blue', 'contacted' => 'amber', 'viewing' => 'green', 'closed' => 'zinc'][$e->status]">{{ \App\Models\ListingEnquiry::STATUSES[$e->status] }}</flux:badge>
                        <span class="text-xs text-zinc-500">{{ $e->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                        {{ $e->unit?->code }} · {{ $e->unit?->unitType?->name ?? $e->unit?->type }} at {{ $e->unit?->property?->name }}
                        @if ($e->preferred_date) · wants to view <b>{{ $e->preferred_date->format('D j M') }}</b>@endif
                    </div>
                    @if ($e->message)<div class="mt-2 text-sm italic text-zinc-600 dark:text-zinc-300">"{{ $e->message }}"</div>@endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <flux:button size="sm" icon="phone" :href="'tel:+'.$e->phone">{{ \App\Support\Phone::display($e->phone) }}</flux:button>
                    <flux:button size="sm" icon="chat-bubble-oval-left" :href="'https://wa.me/'.$e->phone.'?text='.rawurlencode('Hello '.$e->name.', this is about '.($e->unit?->code ?? 'the house').' you asked to view on RentDesk.')" target="_blank">WhatsApp</flux:button>
                    <form method="POST" action="{{ route('enquiries.update', $e->id) }}" class="flex items-center gap-1">@csrf @method('PUT')
                        <select name="status" onchange="this.form.submit()" class="rounded-lg border-zinc-200 py-1 text-sm dark:border-zinc-700 dark:bg-zinc-800" aria-label="Status">
                            @foreach (\App\Models\ListingEnquiry::STATUSES as $k => $l)<option value="{{ $k }}" @selected($e->status === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </form>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600"><flux:text>No viewing requests here yet.</flux:text></div>
        @endforelse
    </div>
    {{ $enquiries->links() }}
</div>
@endsection
