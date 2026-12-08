@extends('layouts.app')
@section('title', 'Analytics · RentDesk')

@php
    use App\Support\Money;
    $labels = $series->pluck('label')->all();
    $col = fn ($k) => $series->pluck($k)->all();
    $delta = function ($v, $suffix = '%') {
        if ($v === null) return '';
        $up = $v >= 0;
        return '<span class="'.($up ? 'text-green-700 dark:text-green-400' : 'text-red-600 dark:text-red-400').'">'.($up ? '▲ ' : '▼ ').abs($v).$suffix.'</span>';
    };
    $tile = 'rounded-xl border border-zinc-200 p-4 dark:border-zinc-700';
    $card = 'rounded-xl border border-zinc-200 p-5 dark:border-zinc-700';
@endphp

@section('content')
<div class="flex flex-col gap-6" x-data="{ table: false }">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Analytics</flux:heading>
            <flux:text>How your rentals are doing over time{{ $property ? ' at '.$property->name : '' }}: money in, empty units, who's leaving and what repairs cost.</flux:text>
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            @if ($properties->count() > 1)
                <flux:select name="property" class="w-48" onchange="this.form.submit()">
                    <flux:select.option value="">All properties</flux:select.option>
                    @foreach ($properties as $p)<flux:select.option :value="$p->id" :selected="$property?->id === $p->id">{{ $p->name }}</flux:select.option>@endforeach
                </flux:select>
            @endif
            <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
                @foreach ([6 => '6 months', 12 => '12 months', 24 => '2 years'] as $m => $l)
                    <a href="{{ request()->fullUrlWithQuery(['months' => $m]) }}" class="rounded-md px-3 py-1.5 font-medium {{ $months === $m ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500' }}">{{ $l }}</a>
                @endforeach
            </div>
        </form>
    </div>

    {{-- Headline numbers --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $tile }}">
            <div class="text-sm text-zinc-500">Collected this month</div>
            <div class="mt-1 text-2xl font-bold">{{ Money::format($kpis['collected']) }}</div>
            <div class="mt-1 text-xs text-zinc-500">{!! $delta($kpis['collected_change']) !!} {{ $kpis['collected_change'] !== null ? 'vs last month' : '' }}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-sm text-zinc-500">This month's bills paid</div>
            <div class="mt-1 text-2xl font-bold">{{ $kpis['collection_rate'] !== null ? $kpis['collection_rate'].'%' : '—' }}</div>
            <div class="mt-1 text-xs text-zinc-500">{{ $kpis['collection_rate_prev'] !== null ? 'Last month: '.$kpis['collection_rate_prev'].'%' : 'No bills yet this month' }}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-sm text-zinc-500">Occupancy</div>
            <div class="mt-1 text-2xl font-bold">{{ $kpis['occupancy'] !== null ? $kpis['occupancy'].'%' : '—' }}</div>
            <div class="mt-1 text-xs text-zinc-500">{{ $kpis['occupied'] }} of {{ $kpis['units'] }} units let{{ $kpis['vacant_rent'] ? ' · '.Money::format($kpis['vacant_rent']).'/month empty' : '' }}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-sm text-zinc-500">Owed to you now</div>
            <div class="mt-1 text-2xl font-bold">{{ Money::format($kpis['arrears']) }}</div>
            <div class="mt-1 text-xs text-zinc-500">{{ $kpis['arrears_leases'] }} {{ str('tenant')->plural($kpis['arrears_leases']) }} behind</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-sm text-zinc-500">Tenant turnover (12 months)</div>
            <div class="mt-1 text-2xl font-bold">{{ $kpis['turnover'] !== null ? $kpis['turnover'].'%' : '—' }}</div>
            <div class="mt-1 text-xs text-zinc-500">{{ $kpis['avg_stay_months'] !== null ? 'Tenants who left stayed '.$kpis['avg_stay_months'].' months on average' : 'Nobody has moved out yet' }}</div>
        </div>
        <div class="{{ $tile }}">
            <div class="text-sm text-zinc-500">Days to fix a repair</div>
            <div class="mt-1 text-2xl font-bold">{{ $kpis['fix_days'] ?? '—' }}</div>
            <div class="mt-1 text-xs text-zinc-500">{{ $kpis['open_repairs'] }} open now</div>
        </div>
        <div class="{{ $tile }} sm:col-span-2">
            <div class="text-sm text-zinc-500">What stands out</div>
            @forelse ($insights as [$kind, $text])
                <div class="mt-2 flex gap-2 text-sm">
                    <flux:icon :name="$kind === 'warn' ? 'exclamation-triangle' : ($kind === 'good' ? 'check-circle' : 'information-circle')" variant="mini"
                        class="mt-0.5 shrink-0 {{ $kind === 'warn' ? 'text-amber-600' : ($kind === 'good' ? 'text-green-600' : 'text-zinc-400') }}" />
                    <span>{{ $text }}</span>
                </div>
            @empty
                <div class="mt-2 text-sm text-zinc-500">Nothing unusual. Trends show up here once you have a few months of bills and payments.</div>
            @endforelse
        </div>
    </div>

    <div class="flex justify-end">
        <button type="button" class="text-sm underline" x-on:click="table = ! table" x-text="table ? 'Show charts' : 'Show the numbers as a table'">Show the numbers as a table</button>
    </div>

    {{-- Charts --}}
    <div class="grid gap-6 lg:grid-cols-2" x-show="! table">
        <div class="{{ $card }} lg:col-span-2">
            <flux:heading>Billed vs collected</flux:heading>
            <flux:text class="text-xs">Billed: invoices for that month. Collected: payments received that month, for any month's bill.</flux:text>
            <x-chart class="mt-3" :labels="$labels" format="money" :height="280"
                :series="[['name' => 'Billed', 'data' => $col('billed'), 'slot' => 1], ['name' => 'Collected', 'data' => $col('collected'), 'slot' => 2]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Share of each month's bills paid</flux:heading>
            <flux:text class="text-xs">Late payments count. Older months reach 100% as tenants catch up.</flux:text>
            <x-chart class="mt-3" type="line" :labels="$labels" format="percent" :max="100" :series="[['name' => 'Paid', 'data' => $col('collection_rate'), 'slot' => 1]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Still unpaid from each month</flux:heading>
            <flux:text class="text-xs">What tenants still owe on each month's bills, today.</flux:text>
            <x-chart class="mt-3" :labels="$labels" format="money" :series="[['name' => 'Unpaid', 'data' => $col('unpaid'), 'slot' => 2]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Occupancy</flux:heading>
            <flux:text class="text-xs">Share of units with a tenant at the end of each month.</flux:text>
            <x-chart class="mt-3" type="line" :labels="$labels" format="percent" :max="100" :series="[['name' => 'Occupied', 'data' => $col('occupancy'), 'slot' => 1]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Move-ins and move-outs</flux:heading>
            <flux:text class="text-xs">More move-outs than move-ins means you're losing tenants.</flux:text>
            <x-chart class="mt-3" :labels="$labels" :series="[['name' => 'Moved in', 'data' => $col('move_ins'), 'slot' => 1], ['name' => 'Moved out', 'data' => $col('move_outs'), 'slot' => 2]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Water used</flux:heading>
            <flux:text class="text-xs">Units on the meters, all houses together. A sudden jump can mean a leak.</flux:text>
            <x-chart class="mt-3" :labels="$labels" :series="[['name' => 'Water units', 'data' => $col('water_usage'), 'slot' => 3]]" />
        </div>
        <div class="{{ $card }}">
            <flux:heading>Repair costs</flux:heading>
            <flux:text class="text-xs">Approved cost of repairs reported each month.</flux:text>
            <x-chart class="mt-3" :labels="$labels" format="money" :series="[['name' => 'Repair cost', 'data' => $col('repairs_cost'), 'slot' => 2]]" />
        </div>
    </div>

    {{-- Same numbers as a table --}}
    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700" x-show="table" x-cloak>
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-3 py-2">Month</th><th class="px-3 py-2 text-right">Billed</th><th class="px-3 py-2 text-right">Collected</th><th class="px-3 py-2 text-right">Bills paid</th><th class="px-3 py-2 text-right">Still unpaid</th><th class="px-3 py-2 text-right">Occupancy</th><th class="px-3 py-2 text-right">In / out</th><th class="px-3 py-2 text-right">Water</th><th class="px-3 py-2 text-right">Repairs</th><th class="px-3 py-2 text-right">Repair cost</th></tr>
            </thead>
            <tbody>
            @foreach ($series->reverse() as $r)
                <tr class="border-t border-zinc-200 dark:border-zinc-700">
                    <td class="px-3 py-2 font-medium">{{ $r['label'] }}</td>
                    <td class="px-3 py-2 text-right">{{ Money::format($r['billed']) }}</td>
                    <td class="px-3 py-2 text-right">{{ Money::format($r['collected']) }}</td>
                    <td class="px-3 py-2 text-right">{{ $r['collection_rate'] !== null ? $r['collection_rate'].'%' : '—' }}</td>
                    <td class="px-3 py-2 text-right">{{ Money::format($r['unpaid']) }}</td>
                    <td class="px-3 py-2 text-right">{{ $r['occupancy'] !== null ? $r['occupancy'].'%' : '—' }} <span class="text-xs text-zinc-500">{{ $r['occupied'] }}/{{ $r['units'] }}</span></td>
                    <td class="px-3 py-2 text-right">{{ $r['move_ins'] }} / {{ $r['move_outs'] }}</td>
                    <td class="px-3 py-2 text-right">{{ number_format($r['water_usage']) }}</td>
                    <td class="px-3 py-2 text-right">{{ $r['repairs_opened'] }}</td>
                    <td class="px-3 py-2 text-right">{{ Money::format($r['repairs_cost']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    {{-- Breakdowns --}}
    <div class="grid gap-6 lg:grid-cols-2">
        @if ($byProperty->count() > 1)
            <div class="{{ $card }} lg:col-span-2">
                <flux:heading>By property ({{ $months }} months)</flux:heading>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs uppercase tracking-wide text-zinc-500"><tr><th class="py-2">Property</th><th class="py-2 text-right">Units</th><th class="py-2 text-right">Occupancy</th><th class="py-2 text-right">Billed</th><th class="py-2 text-right">Collected</th><th class="py-2 text-right">Bills paid</th><th class="py-2 text-right">Owed now</th></tr></thead>
                        <tbody>
                        @foreach ($byProperty as $p)
                            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                                <td class="py-2 font-medium">{{ $p['name'] }}</td><td class="py-2 text-right">{{ $p['units'] }}</td>
                                <td class="py-2 text-right">{{ $p['occupancy'] !== null ? $p['occupancy'].'%' : '—' }}</td>
                                <td class="py-2 text-right">{{ Money::format($p['billed']) }}</td><td class="py-2 text-right">{{ Money::format($p['collected']) }}</td>
                                <td class="py-2 text-right">{{ $p['collection_rate'] !== null ? $p['collection_rate'].'%' : '—' }}</td>
                                <td class="py-2 text-right font-semibold">{{ Money::format($p['arrears']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="{{ $card }}">
            <flux:heading>Unit types: what fills and what doesn't</flux:heading>
            <table class="mt-3 w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-zinc-500"><tr><th class="py-2">Type</th><th class="py-2 text-right">Units</th><th class="py-2 text-right">Empty</th><th class="py-2 text-right">Avg rent</th></tr></thead>
                <tbody>
                @forelse ($byType as $t)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="py-2 font-medium">{{ $t['type'] }}</td><td class="py-2 text-right">{{ $t['units'] }}</td>
                        <td class="py-2 text-right {{ $t['units'] && $t['vacant'] / $t['units'] >= 0.3 ? 'font-semibold text-amber-700 dark:text-amber-400' : '' }}">{{ $t['vacant'] }}</td>
                        <td class="py-2 text-right">{{ Money::format($t['avg_rent']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center text-zinc-500">No units yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="{{ $card }}">
            <flux:heading>Who owes the most</flux:heading>
            <table class="mt-3 w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-zinc-500"><tr><th class="py-2">House</th><th class="py-2">Tenant</th><th class="py-2 text-right">Owes</th><th class="py-2 text-right">Late</th></tr></thead>
                <tbody>
                @forelse ($owing as $o)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="py-2 font-medium">{{ $o['unit'] }}</td>
                        <td class="py-2">{{ $o['tenant'] }}@if ($o['moved_out']) <span class="text-xs text-zinc-500">(moved out)</span>@endif</td>
                        <td class="py-2 text-right font-semibold">{{ Money::format($o['balance']) }}</td>
                        <td class="py-2 text-right">{{ $o['days_late'] }} days</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center text-zinc-500">Nobody owes anything.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="{{ $card }}">
            <flux:heading>How tenants pay ({{ $months }} months)</flux:heading>
            @if ($methods->isNotEmpty())
                <x-chart class="mt-3" type="hbar" :height="max(120, 44 * $methods->count())" format="money"
                    :labels="$methods->map(fn ($m) => ['stk' => 'M-Pesa prompt', 'paybill' => 'M-Pesa Paybill', 'qr_stk' => 'QR', 'cash' => 'Cash', 'bank' => 'Bank', 'mpesa' => 'M-Pesa'][$m['method']] ?? ucfirst($m['method']))->all()"
                    :series="[['name' => 'Collected', 'data' => $methods->pluck('cents')->all(), 'slot' => 2]]" />
            @else
                <flux:text class="mt-3">No payments in this period.</flux:text>
            @endif
        </div>

        <div class="{{ $card }}">
            <flux:heading>Repairs by type ({{ $months }} months)</flux:heading>
            <table class="mt-3 w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-zinc-500"><tr><th class="py-2">Type</th><th class="py-2 text-right">Reported</th><th class="py-2 text-right">Cost</th></tr></thead>
                <tbody>
                @forelse ($repairCategories as $r)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700"><td class="py-2 font-medium">{{ ucfirst($r['category']) }}</td><td class="py-2 text-right">{{ $r['count'] }}</td><td class="py-2 text-right">{{ Money::format($r['cost']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-zinc-500">No repairs reported.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
