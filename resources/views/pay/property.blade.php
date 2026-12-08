@extends('layouts.public')
@section('title', 'Pay rent · '.$property->name)

@section('content')
    <div>
        <div class="text-sm text-zinc-500">{{ $account->name }}</div>
        <h1 class="text-2xl font-bold">Pay rent at {{ $property->name }}</h1>
        <p class="mt-1 text-sm text-zinc-500">Enter your house number to see what's due. No account needed.</p>
    </div>

    <form method="GET" class="flex flex-col gap-3 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-800">
        <label for="house" class="text-sm font-medium">House number</label>
        <input id="house" name="house" value="{{ $house }}" autocapitalize="characters" autocomplete="off" required autofocus
               placeholder="e.g. A4" class="rounded-lg border border-zinc-300 bg-white px-3 py-3 text-lg uppercase dark:border-zinc-600 dark:bg-zinc-900">
        @if ($error)<p class="text-sm font-medium text-red-600">{{ $error }}</p>@endif
        <button class="rounded-lg bg-zinc-900 px-4 py-3 font-semibold text-white dark:bg-white dark:text-zinc-900">See amount due</button>
    </form>
@endsection
