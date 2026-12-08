@extends('layouts.app')
@section('title', 'Report a problem · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:link :href="route('maintenance.index')" class="text-sm">← Repairs</flux:link>
        <flux:heading size="xl" class="mt-2">Report a problem</flux:heading>
        <flux:text>The caretaker gets an SMS straight away. Photos help them bring the right tools.</flux:text>
    </div>

    @include('forms.report-problem')
</div>
@endsection
