@extends('layouts.app')
@section('title', 'Water readings · RentDesk')

@php use App\Support\Money; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Water readings · {{ $periodLabel }}</flux:heading>
            <flux:text>{{ $done }} of {{ $rows->count() }} houses done. Each charge goes onto that tenant's invoice automatically.</flux:text>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <flux:input type="month" name="period" :value="$period" :max="now()->format('Y-m')" onchange="this.form.submit()" />
            <flux:select name="property" onchange="this.form.submit()">
                <flux:select.option value="">All properties</flux:select.option>
                @foreach ($properties as $p)
                    <flux:select.option :value="$p->id" :selected="$propertyFilter === $p->id">{{ $p->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </form>
    </div>

    <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
        <div class="h-full rounded-full bg-accent" style="width: {{ $rows->count() ? round($done / $rows->count() * 100) : 0 }}%"></div>
    </div>

    <form method="POST" action="{{ route('water.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="period" value="{{ $period }}">
        @if ($propertyFilter)<input type="hidden" name="property" value="{{ $propertyFilter }}">@endif

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">House</th>
                        <th class="px-4 py-3">Tenant</th>
                        <th class="px-4 py-3 text-right">Last reading</th>
                        <th class="px-4 py-3">This month</th>
                        <th class="px-4 py-3 text-right">Units used</th>
                        <th class="px-4 py-3 text-right">Charge</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $u = $row['unit']; $r = $row['reading']; $rate = $u->property->water_rate_cents / 100;
                            $min = $u->property->water_min_charge_cents / 100;
                        @endphp
                        <tr class="border-t border-zinc-200 dark:border-zinc-700"
                            x-data="{ prev: {{ $row['previous'] ?? 'null' }}, val: @js($r?->current), rate: {{ $rate }}, min: {{ $min }},
                                      get used() { if (this.val === null || this.val === '' || this.prev === null) return null; return Number(this.val) - this.prev; } }">
                            <td class="px-4 py-3"><div class="font-semibold">{{ $u->code }}</div><div class="text-xs text-zinc-500">{{ $u->meter_no ? 'Meter '.$u->meter_no : Money::format($u->property->water_rate_cents).'/unit' }}</div></td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $u->activeLease?->tenant->user->name }}</td>
                            <td class="px-4 py-3 text-right">{{ $row['previous'] !== null ? number_format($row['previous']) : '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <input type="number" inputmode="numeric" min="{{ $row['previous'] ?? 0 }}" name="readings[{{ $u->id }}]" x-model="val"
                                           placeholder="{{ $row['previous'] !== null ? 'e.g. '.($row['previous'] + (int) round($row['average'] ?? 10)) : 'Reading' }}"
                                           @if ($r?->status === 'billed' && ! $isLandlord) readonly @endif
                                           class="w-32 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base dark:border-white/10 dark:bg-white/10"
                                           aria-label="Reading for {{ $u->code }}">
                                    <label class="cursor-pointer text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200" title="Attach a meter photo">
                                        <flux:icon.camera variant="mini" />
                                        <input type="file" name="photos[{{ $u->id }}]" accept="image/*" capture="environment" class="hidden">
                                    </label>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right" :class="used !== null && used < 0 ? 'text-red-600 font-semibold' : ''">
                                <span x-text="used === null ? '—' : (used < 0 ? 'Too low' : used)"></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <span x-text="used === null || used < 0 ? '—' : 'KES ' + Math.max(used * rate, min).toLocaleString('en-KE')"></span>
                            </td>
                            <td class="px-4 py-3">
                                @if (! $r)
                                    <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200">To do</span>
                                @elseif ($r->status === 'flagged')
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full bg-orange-100 px-2.5 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-900/40 dark:text-orange-300" title="Average {{ round($row['average'] ?? 0) }} units">High, check</span>
                                        @if ($isLandlord)
                                            <flux:button size="xs" type="submit" form="confirm-{{ $r->id }}">Confirm</flux:button>
                                        @endif
                                    </div>
                                @elseif ($r->status === 'billed')
                                    <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/40 dark:text-green-300">Billed</span>
                                @else
                                    <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-semibold text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">Saved</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-500">No occupied houses here.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rows->isNotEmpty())
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="check">Save readings</flux:button>
            </div>
        @endif
    </form>

    {{-- Confirm forms live outside the main form (forms can't be nested) --}}
    @foreach ($rows as $row)
        @if ($row['reading']?->status === 'flagged')
            <form id="confirm-{{ $row['reading']->id }}" method="POST" action="{{ route('water.confirm', $row['reading']->id) }}" class="hidden">@csrf</form>
        @endif
    @endforeach
</div>
@endsection
