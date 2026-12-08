@extends('layouts.app')
@section('title', ($property->exists ? 'Edit '.$property->name : 'Add property').' · RentDesk')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <div>
        <flux:link :href="$property->exists ? route('landlord.properties.show', $property->id) : route('landlord.properties')" class="text-sm">← Back</flux:link>
        <flux:heading size="xl" class="mt-2">{{ $property->exists ? 'Edit '.$property->name : 'Add a property' }}</flux:heading>
    </div>

    @include('forms.property')
</div>
@endsection
