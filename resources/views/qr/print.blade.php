@extends('layouts.print')
@section('title', 'QR stickers · '.$property->name)

@section('content')
    <style>@media print { .sticker { break-inside: avoid; } }</style>
    <div class="mb-6 flex items-end justify-between">
        <div>
            <div class="text-xl font-bold">{{ $property->name }}</div>
            <div class="text-sm text-zinc-500">QR stickers · cut along the lines</div>
        </div>
        <div class="text-right text-sm text-zinc-500">{{ $account->name }}</div>
    </div>

    <div class="sticker mb-6 flex items-center gap-6 rounded-xl border-2 border-dashed border-zinc-300 p-5">
        <x-qr :url="route('pay.property', $property->qr_token)" :size="170" />
        <div>
            <div class="text-2xl font-extrabold">Pay rent here</div>
            <div class="mt-1 text-zinc-600">Scan with your phone camera and enter your house number.</div>
            @if ($account->paybill_display)
                <div class="mt-3 text-sm">Or M-Pesa Paybill <b>{{ $account->paybill_display }}</b>, account = your house code (e.g. {{ $property->code_prefix }}-A4)</div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-3 gap-3">
        @foreach ($property->units as $u)
            <div class="sticker flex flex-col items-center gap-2 rounded-xl border-2 border-dashed border-zinc-300 p-3 text-center">
                <div class="text-lg font-extrabold">{{ $u->code }}</div>
                <x-qr :url="$u->payUrl()" :size="120" />
                <div class="text-xs text-zinc-600">Scan to see rent due and pay</div>
                @if ($account->paybill_display)<div class="text-[11px]">Paybill <b>{{ $account->paybill_display }}</b> · Acc <b>{{ $u->code }}</b></div>@endif
            </div>
        @endforeach
    </div>
@endsection
