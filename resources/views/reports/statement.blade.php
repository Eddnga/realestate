@extends('layouts.print')
@section('title', 'Statement · '.$lease->tenant->user->name)

@php use App\Support\Money; $final = $lines->last()['balance'] ?? 0; @endphp

@section('content')
    <div class="flex items-start justify-between gap-6">
        <div>
            <div class="text-xl font-bold">{{ $account->name }}</div>
            <div class="text-sm text-zinc-500">{{ $lease->unit->property->name }}{{ $lease->unit->property->location ? ', '.$lease->unit->property->location : '' }}</div>
            @if ($account->paybill_display)<div class="text-sm text-zinc-500">Paybill {{ $account->paybill_display }}</div>@endif
        </div>
        <div class="text-right">
            <div class="text-2xl font-bold">Statement</div>
            <div class="text-sm text-zinc-500">{{ now()->format('j F Y') }}</div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 rounded-lg bg-zinc-50 p-4 text-sm">
        <div><div class="text-xs text-zinc-500">Tenant</div><div class="font-semibold">{{ $lease->tenant->user->name }}</div><div>{{ \App\Support\Phone::display($lease->tenant->user->phone) }}</div></div>
        <div><div class="text-xs text-zinc-500">House</div><div class="font-semibold">{{ $lease->unit->code }}</div><div>Since {{ $lease->start_date->format('j M Y') }}{{ $lease->end_date ? ' to '.$lease->end_date->format('j M Y') : '' }}</div></div>
    </div>

    <table class="mt-6 w-full text-sm">
        <thead class="border-b-2 border-zinc-300 text-left text-xs uppercase tracking-wide text-zinc-500">
            <tr><th class="py-2">Date</th><th class="py-2">Details</th><th class="py-2">Ref</th><th class="py-2 text-right">Charged</th><th class="py-2 text-right">Paid</th><th class="py-2 text-right">Balance</th></tr>
        </thead>
        <tbody>
            @forelse ($lines as $l)
                <tr class="border-b border-zinc-100">
                    <td class="py-1.5 whitespace-nowrap">{{ $l['date']->format('j M Y') }}</td>
                    <td class="py-1.5">{{ $l['text'] }}</td>
                    <td class="py-1.5 text-zinc-500">{{ $l['ref'] }}</td>
                    <td class="py-1.5 text-right whitespace-nowrap">{{ $l['debit'] ? Money::format($l['debit'], false) : '' }}</td>
                    <td class="py-1.5 text-right whitespace-nowrap">{{ $l['credit'] ? Money::format($l['credit'], false) : '' }}</td>
                    <td class="py-1.5 text-right whitespace-nowrap font-medium">{{ Money::format($l['balance'], false) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-zinc-500">Nothing yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="mt-6 flex justify-end">
        <div class="rounded-lg bg-zinc-900 px-5 py-3 text-right text-white">
            <div class="text-xs opacity-70">{{ $final > 0 ? 'Balance due' : ($final < 0 ? 'In credit' : 'Balance') }}</div>
            <div class="text-2xl font-bold">{{ Money::format(abs($final)) }}</div>
        </div>
    </div>
@endsection
