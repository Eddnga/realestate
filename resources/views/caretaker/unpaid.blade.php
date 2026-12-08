@extends('layouts.app')
@section('title', 'Unpaid rent · RentDesk')

@php use App\Support\Money; use App\Support\Phone; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Unpaid rent</flux:heading>
        <flux:text>{{ $invoices->count() }} unpaid {{ Str::plural('invoice', $invoices->count()) }} on your properties. Reminders also go out automatically.</flux:text>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">House</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Due</th><th class="px-4 py-3 text-right">Balance</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody>
                @forelse ($invoices as $inv)
                    @php $late = (int) $inv->due_date->copy()->startOfDay()->diffInDays(today(), false); @endphp
                    <tr class="border-t border-zinc-200 dark:border-zinc-700">
                        <td class="px-4 py-3 font-medium">{{ $inv->lease->unit->code }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $inv->lease->tenant->user->name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap"><a href="tel:+{{ $inv->lease->tenant->user->phone }}" class="underline">{{ Phone::display($inv->lease->tenant->user->phone) }}</a></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $inv->due_date->format('j M') }}@if ($late > 0) <span class="text-xs text-red-600">· {{ $late }}d late</span>@endif</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">{{ Money::format($inv->balance_cents) }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('invoices.remind', $inv->id) }}">@csrf
                                <flux:button size="sm" type="submit" icon="chat-bubble-left-ellipsis">Send reminder</flux:button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">Everyone on your properties has paid.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
