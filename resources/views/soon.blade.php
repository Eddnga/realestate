@extends('layouts.app')
@section('title', $name.' · RentDesk')

@section('content')
    <div class="mx-auto flex max-w-lg flex-col items-center gap-4 py-16 text-center">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-zinc-100 dark:bg-zinc-700">
            <flux:icon.wrench-screwdriver class="size-7 text-zinc-500 dark:text-zinc-300" />
        </span>
        <flux:heading size="xl">{{ $name }}</flux:heading>
        <flux:text>{{ $description }}</flux:text>
        <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200">Coming in stage {{ $stage }}</span>
        <flux:button :href="route('home')" icon="arrow-left" class="mt-2">Back to dashboard</flux:button>
    </div>
@endsection
