@extends('layouts.app')
@section('title', 'Move in tenant · RentDesk')

@php use App\Support\Money; @endphp

@section('content')
<div class="mx-auto flex max-w-3xl flex-col gap-6">
    <div>
        <flux:link :href="route('tenants.index')" class="text-sm">← Tenants</flux:link>
        <flux:heading size="xl" class="mt-2">Move in a tenant</flux:heading>
        <flux:text>They'll get an SMS with their rent, due day and how to pay, and can log in with their phone number.</flux:text>
    </div>

    @include('forms.move-in')
</div>
@endsection
