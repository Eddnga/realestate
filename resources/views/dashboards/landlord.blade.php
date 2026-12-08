@extends('layouts.app')
@section('title', 'Dashboard · RentDesk')

@php
    use App\Support\Money;
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $dot = ['red' => 'bg-red-500', 'amber' => 'bg-amber-500', 'blue' => 'bg-sky-500', 'green' => 'bg-green-600', 'zinc' => 'bg-zinc-400'];
    $chip = [
        'red' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
        'orange' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
        'green' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'zinc' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200',
    ];
    $box = 'rounded-xl border border-zinc-200 p-5 dark:border-zinc-700';
    $more = 'flex size-8 items-center justify-center rounded-full border border-zinc-200 text-zinc-500 hover:border-zinc-400 hover:text-zinc-900 dark:border-zinc-700 dark:hover:text-white';
@endphp

@section('content')
<div class="flex flex-col gap-6">
    {{-- Greeting and quick actions --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}</flux:heading>
            <flux:text>{{ now()->format('F Y') }} · {{ $pct }}% of rent collected</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('notices.index', ['new' => 1])" icon="megaphone">Send notice</flux:button>
            <flux:modal.trigger name="move-in"><flux:button icon="plus" variant="primary">Move in tenant</flux:button></flux:modal.trigger>
        </div>
    </div>

    {{-- Headline numbers --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($cards as [$label, $value, $sub, $icon, $progress])
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between text-sm text-zinc-500">
                    <span>{{ $label }}</span>
                    <span class="flex size-8 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-700"><flux:icon :name="$icon" variant="mini" class="text-zinc-500 dark:text-zinc-300" /></span>
                </div>
                <div class="mt-1 text-3xl font-bold whitespace-nowrap">{{ $value }}</div>
                <div class="mt-1 text-xs text-zinc-500">{{ $sub }}</div>
                @if ($progress !== null)
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full bg-accent" style="width: {{ $progress }}%"></div></div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- ===== Left: the work ===== --}}
        <div class="flex flex-col gap-6 xl:col-span-2">

            {{-- Needs your attention --}}
            <div class="{{ $box }}">
                <flux:heading size="lg" class="mb-2">Needs your attention</flux:heading>
                @forelse ($attention as [$label, $url, $tone])
                    <a href="{{ $url }}" class="flex min-h-11 items-center gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 hover:text-green-700 dark:border-zinc-700 dark:hover:text-green-400">
                        <span class="size-2.5 shrink-0 rounded-full {{ $dot[$tone] }}"></span>
                        <span class="flex-1 font-medium">{{ $label }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
                @empty
                    <flux:text>Nothing is waiting on you right now.</flux:text>
                @endforelse
            </div>

            {{-- Overdue rent --}}
            <div class="{{ $box }}">
                <div class="mb-3 flex items-center justify-between">
                    <flux:heading size="lg">Unpaid rent this month</flux:heading>
                    <a href="{{ route('invoices.index') }}" class="{{ $more }}" aria-label="All invoices"><flux:icon.arrow-up-right variant="micro" /></a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <tbody>
                            @forelse ($overdue as $row)
                                @php $inv = $row['invoice']; $u = $inv->lease->tenant->user; @endphp
                                <tr class="border-t border-zinc-200 first:border-t-0 dark:border-zinc-700">
                                    <td class="py-2.5 pr-3 font-medium whitespace-nowrap">{{ $inv->lease->unit->code }}</td>
                                    <td class="py-2.5 pr-3">
                                        <div class="flex items-center gap-2">
                                            <flux:avatar size="xs" :name="$u->name" :initials="$u->initials()" />
                                            <span class="whitespace-nowrap">{{ $u->name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-3 text-zinc-500 whitespace-nowrap">
                                        {{ $row['late'] > 0 ? $row['late'].' '.str('day')->plural($row['late']).' late' : 'Due '.$inv->due_date->format('j M') }}
                                    </td>
                                    <td class="py-2.5 pr-3 text-right font-semibold whitespace-nowrap">{{ Money::format($inv->balance_cents) }}</td>
                                    <td class="py-2.5 text-right"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $chip[$row['tone']] }}">{{ $row['label'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td class="py-4 text-zinc-500">Everyone has paid this month.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- New repair requests --}}
            <div class="{{ $box }}">
                <div class="mb-3 flex items-center justify-between">
                    <flux:heading size="lg">New repair requests</flux:heading>
                    <a href="{{ route('maintenance.index') }}" class="{{ $more }}" aria-label="All repairs"><flux:icon.arrow-up-right variant="micro" /></a>
                </div>
                <div class="grid gap-3 md:grid-cols-3">
                    @forelse ($newRequests as $r)
                        <div class="rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                            <div class="flex items-center gap-2">
                                <flux:avatar size="sm" :name="$r->raiser->name" :initials="$r->raiser->initials()" />
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium">{{ $r->raiser->name }}</div>
                                    <div class="text-xs text-zinc-500">{{ $r->unit->code }} · {{ $r->created_at->diffForHumans() }}</div>
                                </div>
                            </div>
                            <div class="mt-2 text-sm font-medium">{{ $r->title }}</div>
                            <p class="mt-1 line-clamp-2 text-xs text-zinc-500">{{ $r->description ?: ucfirst($r->category).' · '.ucfirst($r->priority).' priority' }}</p>
                        </div>
                    @empty
                        <flux:text class="md:col-span-3">No new requests.</flux:text>
                    @endforelse
                </div>
            </div>

            {{-- Vacant units --}}
            <div class="{{ $box }}">
                <div class="mb-3 flex items-center justify-between">
                    <flux:heading size="lg">Vacant units</flux:heading>
                    <a href="{{ route('landlord.properties') }}" class="{{ $more }}" aria-label="All units"><flux:icon.arrow-up-right variant="micro" /></a>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                    @forelse ($vacantUnits as $v)
                        <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
                            <div class="flex h-24 items-center justify-center bg-zinc-100 dark:bg-zinc-800"><flux:icon.key class="size-8 text-zinc-400" /></div>
                            <div class="flex items-start justify-between gap-2 p-3 text-sm">
                                <div><div class="font-semibold">{{ $v->code }}</div><div class="text-xs text-zinc-500">{{ $v->property->name }}</div></div>
                                <div class="text-right"><div class="font-semibold whitespace-nowrap">{{ Money::format($v->rent_cents) }}</div><div class="text-xs text-zinc-500">{{ $v->type }}</div></div>
                            </div>
                            <div class="border-t border-zinc-200 px-3 py-2 dark:border-zinc-700">
                                <button type="button" onclick="openModal('move-in', {unit_id: {{ $v->id }}})" class="text-sm font-medium underline">Move a tenant in</button>
                            </div>
                        </div>
                    @empty
                        <flux:text class="md:col-span-3">Every unit is let. Nice.</flux:text>
                    @endforelse
                </div>
            </div>

            {{-- All properties --}}
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="px-4 pt-4"><flux:heading size="lg">Rent by property</flux:heading></div>
                <table class="mt-2 w-full text-sm">
                    <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                        <tr><th class="px-4 py-3">Property</th><th class="px-4 py-3">Collected</th><th class="px-4 py-3 text-right">Expected</th><th class="px-4 py-3 text-right">Outstanding</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($properties as $p)
                            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                                <td class="px-4 py-3"><div class="font-medium">{{ $p['name'] }}</div><div class="text-xs text-zinc-500">{{ $p['location'] }}</div></td>
                                <td class="px-4 py-3" style="min-width: 150px">
                                    <div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full {{ $p['pct'] >= 90 ? 'bg-green-600' : ($p['pct'] >= 60 ? 'bg-amber-500' : 'bg-red-600') }}" style="width: {{ $p['pct'] }}%"></div></div><span class="w-10 text-right text-xs font-semibold">{{ $p['pct'] }}%</span></div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($p['expected']) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap {{ $p['outstanding'] ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ Money::format($p['outstanding']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ===== Right: property spotlight ===== --}}
        <div class="flex flex-col gap-6">
            @if ($spotlight)
                @php $sp = $spotlight['property']; @endphp
                <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <div class="h-40">
                        @if ($sp->photo_path)
                            <img src="{{ asset('storage/'.$sp->photo_path) }}" alt="{{ $sp->name }}" class="h-full w-full object-cover">
                        @else
                            <x-building-art />
                        @endif
                    </div>

                    @if ($propertyList->count() > 1)
                        <div class="flex gap-1 overflow-x-auto border-b border-zinc-200 px-3 py-2 dark:border-zinc-700">
                            @foreach ($propertyList as $pl)
                                <a href="{{ route('landlord.dashboard', ['property' => $pl->id]) }}"
                                   class="rounded-full px-3 py-1 text-xs font-semibold whitespace-nowrap {{ $pl->id === $sp->id ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}">{{ $pl->name }}</a>
                            @endforeach
                        </div>
                    @endif

                    <div class="p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <flux:heading size="lg">{{ $sp->name }}</flux:heading>
                                <flux:text class="text-xs">{{ $sp->location }}</flux:text>
                            </div>
                            <a href="{{ route('landlord.properties.show', $sp->id) }}" class="{{ $more }}" aria-label="Open property"><flux:icon.arrow-up-right variant="micro" /></a>
                        </div>

                        <div class="mt-4 grid grid-cols-4 gap-2">
                            @foreach ($spotlight['stats'] as [$label, $n])
                                <div><div class="text-xl font-bold">{{ $n }}</div><div class="text-xs text-zinc-500">{{ $label }}</div></div>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            <div class="h-2.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700"><div class="h-full rounded-full bg-accent" style="width: {{ $spotlight['occupancy'] }}%"></div></div>
                            <div class="mt-1 text-xs text-zinc-500">Occupied {{ $spotlight['occupancy'] }}%</div>
                        </div>
                    </div>

                    {{-- Repairs ring --}}
                    @php
                        $total = collect($spotlight['repairs'])->sum(fn ($r) => $r[1]);
                        $circ = 2 * M_PI * 42;
                        $offset = 0;
                    @endphp
                    <div class="border-t border-zinc-200 p-5 dark:border-zinc-700">
                        <div class="mb-3 flex items-center justify-between">
                            <flux:heading>Repairs</flux:heading>
                            <a href="{{ route('maintenance.index') }}" class="{{ $more }}" aria-label="All repairs"><flux:icon.arrow-up-right variant="micro" /></a>
                        </div>
                        <div class="flex items-center gap-5">
                            <div class="relative size-28 shrink-0">
                            <svg viewBox="0 0 100 100" class="size-28 -rotate-90" aria-hidden="true">
                                <circle cx="50" cy="50" r="42" fill="none" stroke="currentColor" stroke-width="9" class="text-zinc-200 dark:text-zinc-700"/>
                                @if ($total)
                                    @foreach ($spotlight['repairs'] as [$label, $n, $color])
                                        @if ($n)
                                            @php $len = $n / $total * $circ; @endphp
                                            <circle cx="50" cy="50" r="42" fill="none" stroke="{{ $color }}" stroke-width="9"
                                                    stroke-dasharray="{{ max(0, $len - 2) }} {{ $circ }}" stroke-dashoffset="{{ -$offset }}" stroke-linecap="round"/>
                                            @php $offset += $len; @endphp
                                        @endif
                                    @endforeach
                                @endif
                            </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <div class="text-xl font-bold">{{ $total }}</div><div class="text-[11px] text-zinc-500">total</div>
                                </div>
                            </div>
                            <div class="grid flex-1 grid-cols-2 gap-x-3 gap-y-2">
                                @foreach ($spotlight['repairs'] as [$label, $n, $color])
                                    <div>
                                        <div class="text-lg font-bold">{{ $n }}</div>
                                        <div class="flex items-center gap-1.5 text-xs text-zinc-500"><span class="size-2 rounded-full" style="background: {{ $color }}"></span>{{ $label }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Caretakers --}}
                    <div class="border-t border-zinc-200 p-5 dark:border-zinc-700">
                        <div class="mb-3 flex items-center justify-between">
                            <flux:heading>On-site caretakers</flux:heading>
                            <a href="{{ route('landlord.caretakers') }}" class="{{ $more }}" aria-label="Manage caretakers"><flux:icon.arrow-up-right variant="micro" /></a>
                        </div>
                        @forelse ($sp->caretakers as $c)
                            <div class="flex items-center justify-between gap-3 py-1.5 text-sm">
                                <div class="flex items-center gap-2">
                                    <flux:avatar size="sm" :name="$c->name" :initials="$c->initials()" />
                                    <span class="font-medium">{{ $c->name }}</span>
                                </div>
                                <span class="text-xs text-zinc-500 whitespace-nowrap">{{ \App\Support\Phone::display($c->phone) }}</span>
                            </div>
                        @empty
                            <flux:text class="text-sm">No caretaker assigned. <flux:link :href="route('landlord.caretakers')">Add one</flux:link></flux:text>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Recent payments --}}
            <div class="{{ $box }}">
                <div class="mb-2 flex items-center justify-between">
                    <flux:heading size="lg">Recent payments</flux:heading>
                    <a href="{{ route('payments.index') }}" class="{{ $more }}" aria-label="All payments"><flux:icon.arrow-up-right variant="micro" /></a>
                </div>
                @forelse ($recentPayments as $pay)
                    <div class="flex items-center justify-between gap-3 border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                        <div class="flex items-center gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300"><flux:icon.arrow-down-left variant="micro" /></span>
                            <div>
                                <div class="font-medium">{{ $pay->lease?->tenant->user->name ?? 'Unknown' }} · {{ $pay->lease?->unit->code }}</div>
                                <div class="text-xs text-zinc-500">{{ ['stk' => 'M-Pesa STK', 'paybill' => 'Paybill', 'qr_stk' => 'QR · M-Pesa', 'cash' => 'Cash', 'bank' => 'Bank'][$pay->method] ?? $pay->method }} · {{ $pay->paid_at->format('j M') }}</div>
                            </div>
                        </div>
                        <span class="font-semibold whitespace-nowrap text-green-700 dark:text-green-400">+{{ Money::format($pay->amount_cents) }}</span>
                    </div>
                @empty
                    <flux:text>No payments yet this month.</flux:text>
                @endforelse
            </div>
        </div>
    </div>
</div>
@include('modals.move-in')
@endsection
