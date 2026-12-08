@extends('layouts.guest')
@section('title', 'Choose where to go · RentDesk')

@section('content')
    <div class="flex flex-col gap-2 text-center">
        <flux:heading size="xl">Where do you want to go?</flux:heading>
        <flux:text>You have more than one role. You can switch any time.</flux:text>
    </div>

    <div class="flex flex-col gap-2">
        @foreach ($workspaces as $w)
            <form method="POST" action="{{ route('workspace.switch') }}">
                @csrf
                <input type="hidden" name="membership_id" value="{{ $w['membership']->id }}">
                <button class="flex w-full items-center justify-between rounded-xl border border-zinc-200 p-4 text-left hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500">
                    <span>
                        <span class="block font-semibold text-zinc-900 dark:text-white">{{ $w['account']->name }}</span>
                        <span class="text-sm text-zinc-500">as {{ $w['role']->label() }}</span>
                    </span>
                    <flux:icon.chevron-right variant="mini" class="text-zinc-400" />
                </button>
            </form>
        @endforeach
    </div>

    <form method="POST" action="{{ route('logout') }}" class="text-center">@csrf
        <flux:button type="submit" variant="ghost" size="sm">Log out</flux:button>
    </form>
@endsection
