@extends('layouts.app')
@section('title', ($isLandlord ? 'Record payment' : 'Record cash').' · RentDesk')

@php use App\Support\Money; use App\Services\PaymentService; @endphp

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        @if ($isLandlord)<flux:link :href="route('payments.index')" class="text-sm">← Payments</flux:link>@endif
        <flux:heading size="xl" class="mt-2">{{ $isLandlord ? 'Record a payment' : 'Record a cash payment' }}</flux:heading>
        <flux:text>{{ $isLandlord ? 'It goes onto the tenant\'s oldest unpaid invoice and they get an SMS receipt.' : 'Your landlord approves it before it counts.' }}</flux:text>
    </div>

    @include('forms.record-payment')
</div>
@endsection
