@extends('layouts.guest')
@section('title', 'Choose where to go · RentDesk')

@section('content')
    <h1 class="text-2xl font-extrabold">Where do you want to go?</h1>
    <p class="mt-1 text-sm text-slate-500">You have more than one role. You can switch any time.</p>

    <div class="mt-5 space-y-2">
        @foreach ($workspaces as $w)
            <form method="POST" action="{{ route('workspace.switch') }}">
                @csrf
                <input type="hidden" name="membership_id" value="{{ $w['membership']->id }}">
                <button class="flex w-full items-center justify-between rounded-xl border border-slate-200 p-4 text-left hover:border-ink">
                    <span>
                        <span class="block font-bold">{{ $w['account']->name }}</span>
                        <span class="text-sm text-slate-500">as {{ $w['role']->label() }}</span>
                    </span>
                    <span aria-hidden="true">→</span>
                </button>
            </form>
        @endforeach
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">@csrf
        <button class="text-sm underline">Log out</button>
    </form>
@endsection
