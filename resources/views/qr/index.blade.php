@extends('layouts.app')
@section('title', 'QR pay codes · RentDesk')

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">QR pay codes</flux:heading>
            <flux:text>Tenants scan, see what's due and the Paybill details. No login. Only the amount due is shown, never names or history.</flux:text>
        </div>
        @if ($selected)
            <flux:button :href="route('landlord.qr.print', $selected->id)" icon="printer" variant="primary">Print stickers for {{ $selected->name }}</flux:button>
        @endif
    </div>

    @if (! $currentAccount->paybill_display)
        <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-900 dark:border-amber-700/60 dark:bg-amber-900/20 dark:text-amber-200">
            Add your Paybill or Till number in <flux:link :href="route('settings.edit')">Settings</flux:link> so the pay pages can show tenants where to pay.
        </div>
    @endif

    @if ($properties->count() > 1)
        <div class="flex flex-wrap gap-1">
            @foreach ($properties as $p)
                <a href="{{ route('landlord.qr', ['property' => $p->id]) }}"
                   class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $selected?->id === $p->id ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">{{ $p->name }}</a>
            @endforeach
        </div>
    @endif

    @if ($selected)
        <div class="grid gap-6 lg:grid-cols-[300px_1fr]">
            <div class="flex flex-col items-center gap-3 rounded-xl border border-zinc-200 p-5 text-center dark:border-zinc-700">
                <flux:heading>Property QR</flux:heading>
                <flux:text class="text-xs">For the gate or notice board. Asks for the house number.</flux:text>
                <x-qr :url="route('pay.property', $selected->qr_token)" :size="200" />
                <a href="{{ route('pay.property', $selected->qr_token) }}" target="_blank" class="text-sm underline">Open the page</a>
                <form method="POST" action="{{ route('landlord.qr.reset-property', $selected->id) }}" onsubmit="return confirm('Make a new property QR? The old sticker stops working.')">@csrf
                    <flux:button type="submit" size="xs" variant="ghost" icon="arrow-path">New code</flux:button>
                </form>
            </div>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading>One QR per house</flux:heading>
                <flux:text class="text-xs">For inside the door or on the lease. Opens that house's bill directly. A new code is made automatically when a tenant moves out.</flux:text>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                    @forelse ($selected->units as $u)
                        <div class="flex flex-col items-center gap-2 rounded-lg border border-zinc-200 p-3 text-center dark:border-zinc-700">
                            <div class="font-semibold">{{ $u->code }}</div>
                            <x-qr :url="$u->payUrl()" :size="112" />
                            <div class="text-xs {{ $u->activeLease ? 'text-zinc-500' : 'text-zinc-400' }}">{{ $u->activeLease ? 'Occupied' : 'Vacant' }}</div>
                            <div class="flex gap-2 text-xs">
                                <a href="{{ $u->payUrl() }}" target="_blank" class="underline">Open</a>
                                <form method="POST" action="{{ route('landlord.qr.reset-unit', $u->id) }}" onsubmit="return confirm(@js('Make a new QR for '.$u->code.'? The old sticker stops working.'))">@csrf
                                    <button type="submit" class="underline">New code</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <flux:text>No rooms yet.</flux:text>
                    @endforelse
                </div>
            </div>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600"><flux:text>Add a property first.</flux:text></div>
    @endif
</div>
@endsection
