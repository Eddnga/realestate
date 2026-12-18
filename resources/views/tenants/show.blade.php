@extends('layouts.app')
@section('title', $tenant->user->name.' · RentDesk')

@php use App\Support\Money; use App\Support\Phone; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div><flux:link :href="route('tenants.index')" class="text-sm">← Tenants</flux:link></div>

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <div class="flex items-center gap-4">
            <flux:avatar size="lg" :name="$tenant->user->name" :initials="$tenant->user->initials()" />
            <div>
                <flux:heading size="xl">{{ $tenant->user->name }}</flux:heading>
                <flux:text>
                    {{ Phone::display($tenant->user->phone) }}
                    @if ($current) · {{ $current->unit->code }}, {{ $current->unit->property->name }} @else · No current unit @endif
                </flux:text>
            </div>
        </div>
        <div class="flex items-center gap-4">
        @if ($current && $isLandlord)
            <flux:button size="sm" icon="banknotes" variant="primary" onclick="openModal('record-payment', {lease_id: {{ $current->id }}})">Record payment</flux:button>
        @endif
        <div class="text-right">
            <div class="text-xs text-zinc-500">Balance</div>
            <div class="text-2xl font-bold whitespace-nowrap {{ $balance ? 'text-red-600 dark:text-red-400' : '' }}">{{ Money::format($balance) }}</div>
        </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- Current lease --}}
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="mb-3 flex items-center justify-between">
                    <flux:heading size="lg">Lease</flux:heading>
                    @if ($current && $canMoveOut)
                        <flux:modal.trigger name="move-out">
                            <flux:button size="sm" icon="arrow-right-start-on-rectangle">Move out</flux:button>
                        </flux:modal.trigger>
                    @endif
                </div>
                @if ($current)
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-zinc-500">Unit</dt><dd class="font-medium">{{ $current->unit->code }} · {{ $current->unit->type }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Since</dt><dd class="font-medium">{{ $current->start_date->format('j M Y') }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Rent due</dt><dd class="font-medium">Day {{ $current->billing_day }} of each month</dd></div>
                        <div><dt class="text-xs text-zinc-500">Rent</dt><dd class="font-medium">{{ Money::format($current->rent_cents) }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Garbage</dt><dd class="font-medium">{{ Money::format($current->unit->garbage_fee_cents) }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Deposit held</dt><dd class="font-medium">{{ Money::format($current->deposit_cents) }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Paybill account</dt><dd class="font-medium">{{ $current->unit->code }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Meter at move-in</dt><dd class="font-medium">{{ $current->opening_reading ?? '—' }}</dd></div>
                    </dl>
                @else
                    <flux:text>No current lease.</flux:text>
                @endif
            </div>

            {{-- Invoices --}}
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <div class="px-4 pt-4"><flux:heading size="lg">Invoices</flux:heading></div>
                <table class="mt-2 w-full text-sm">
                    <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                        <tr><th class="px-4 py-3">Month</th><th class="px-4 py-3">Unit</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-right">Balance</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $inv)
                            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                                <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::createFromFormat('Y-m', $inv->period)->format('F Y') }}</td>
                                <td class="px-4 py-3">{{ $inv->lease->unit->code }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($inv->total_cents) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap {{ $inv->balance_cents ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ Money::format($inv->balance_cents) }}</td>
                                <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $inv->status === 'paid' ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300' : ($inv->status === 'partial' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300') }}">{{ ucfirst($inv->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-zinc-500">No invoices yet. They start with billing in stage 3.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Past leases --}}
            @php $past = $tenant->leases->where('status', 'ended'); @endphp
            @if ($past->isNotEmpty())
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <flux:heading size="lg" class="mb-2">Previous units</flux:heading>
                    @foreach ($past as $l)
                        <div class="flex items-center justify-between border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                            <div><div class="font-medium">{{ $l->unit->code }}</div><div class="text-xs text-zinc-500">{{ $l->start_date->format('M Y') }} – {{ $l->end_date?->format('M Y') }}{{ $l->move_out_note ? ' · '.$l->move_out_note : '' }}</div></div>
                            <div class="text-right text-xs text-zinc-500">Deposit refunded
                                @if ($l->deposit_refund_cents !== null)
                                    <div class="text-sm font-semibold text-zinc-900 dark:text-white">{{ Money::format($l->deposit_refund_cents) }}</div>
                                @elseif ($isLandlord && $l->deposit_cents > 0)
                                    <form method="POST" action="{{ route('tenants.deposit', $l->id) }}" class="mt-1 flex items-center gap-1">@csrf
                                        <input type="number" name="deposit_refund" min="0" max="{{ $l->deposit_cents / 100 }}" step="1" placeholder="of {{ Money::format($l->deposit_cents, false) }}" required
                                            class="w-28 rounded-md border-zinc-200 py-1 text-sm dark:border-zinc-700 dark:bg-zinc-800" aria-label="Deposit refunded">
                                        <flux:button size="xs" type="submit">Save</flux:button>
                                    </form>
                                @else
                                    <div class="text-sm font-semibold text-amber-600">Not settled yet</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            {{-- Details --}}
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading size="lg" class="mb-3">Details</flux:heading>
                <dl class="flex flex-col gap-3 text-sm">
                    <div><dt class="text-xs text-zinc-500">ID number</dt><dd class="font-medium">{{ $tenant->id_number ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Next of kin</dt><dd class="font-medium">{{ $tenant->next_of_kin_name ?: '—' }}@if ($tenant->next_of_kin_phone) · {{ Phone::display($tenant->next_of_kin_phone) }}@endif</dd></div>
                </dl>
            </div>

            {{-- Documents --}}
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading size="lg" class="mb-2">Documents</flux:heading>
                @forelse ($tenant->documents ?? [] as $i => $doc)
                    <a href="{{ route('tenants.document', [$tenant->id, $i]) }}" class="flex items-center gap-2 border-t border-zinc-200 py-2 text-sm first:border-t-0 hover:underline dark:border-zinc-700">
                        <flux:icon.document-text variant="mini" class="text-zinc-400" /> <span class="truncate">{{ $doc['name'] }}</span>
                    </a>
                @empty
                    <flux:text class="text-sm">No documents uploaded.</flux:text>
                @endforelse
            </div>

            {{-- Payments --}}
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="mb-2 flex items-center justify-between">
                    <flux:heading size="lg">Payments</flux:heading>
                    @if ($current)<a href="{{ route('reports.statement', $current->id) }}" class="text-sm underline">Statement</a>@endif
                </div>
                @forelse ($payments as $pay)
                    <div class="flex items-center justify-between border-t border-zinc-200 py-2 text-sm first:border-t-0 dark:border-zinc-700">
                        <div><div class="font-medium">{{ Money::format($pay->amount_cents) }}</div><div class="text-xs text-zinc-500">{{ $pay->paid_at->format('j M Y') }}{{ $pay->mpesa_code ? ' · '.$pay->mpesa_code : '' }}</div></div>
                        <span class="text-xs text-zinc-500">{{ \App\Services\PaymentService::label($pay->method) }}@if ($pay->status === 'matched') · <a href="{{ route('reports.receipt', $pay->id) }}" class="underline">Receipt</a>@endif</span>
                    </div>
                @empty
                    <flux:text class="text-sm">No payments yet.</flux:text>
                @endforelse
            </div>
        </div>
    </div>
</div>

@if ($current && $canMoveOut)
    <flux:modal name="move-out" class="w-full max-w-md">
        <form method="POST" action="{{ route('tenants.move-out', $current->id) }}" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="_modal" value="move-out">
            <div>
                <flux:heading size="lg">Move {{ $tenant->user->name }} out of {{ $current->unit->code }}</flux:heading>
                <flux:text class="mt-1">The unit becomes vacant and gets a new QR pay link. Any unpaid balance stays on their record.</flux:text>
            </div>
            <flux:input name="end_date" type="date" label="Move-out date" :value="old('end_date', now()->toDateString())" required />
            <flux:input name="closing_reading" type="number" min="0" label="Final water meter reading" :value="old('closing_reading')" />
            @if ($isLandlord)
                <flux:input name="deposit_refund" type="number" min="0" step="1" label="Deposit refunded ({{ \App\Support\Market::get('currency') }})"
                            description="Deposit held: {{ Money::format($current->deposit_cents) }}. Subtract any damage or unpaid rent. Leave empty to settle later." :value="old('deposit_refund')" />
            @else
                <flux:text class="text-sm">The deposit ({{ Money::format($current->deposit_cents) }}) is settled by the landlord. They'll get an SMS that the tenant moved out. Note any damage below.</flux:text>
            @endif
            <flux:textarea name="note" label="Note (optional)" rows="2" placeholder="e.g. KES 2,000 kept for a broken window">{{ old('note') }}</flux:textarea>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Move out</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
@if ($current && $isLandlord)
    @include('modals.record-payment')
@endif
@endsection
