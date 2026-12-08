<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'RentDesk')</title>
    @include('layouts.partials.head')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
@php
    $role = $currentRole ?? null;
    $nav = match ($role?->value) {
        'landlord' => [['landlord.dashboard', 'Overview'], ['landlord.caretakers', 'Caretakers']],
        'caretaker' => [['caretaker.dashboard', 'Today']],
        'tenant' => [['tenant.dashboard', 'My rent']],
        default => [],
    };
    $workspaceCount = auth()->user()->memberships()->count();
@endphp
<header class="sticky top-0 z-10 border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-extrabold">
            <span class="inline-block h-7 w-7 rounded-lg bg-brand"></span> RentDesk
        </a>
        @if ($currentAccount ?? null)
            <span class="text-sm text-slate-500">{{ $currentAccount->name }} · {{ $role?->label() }}</span>
        @endif
        <div class="ml-auto flex items-center gap-2">
            @if ($workspaceCount > 1)
                <a href="{{ route('workspace.choose') }}" class="btn btn-light text-sm">Switch</a>
            @endif
            @if (auth()->user()->is_platform_admin)
                <a href="{{ route('admin.accounts') }}" class="btn btn-light text-sm">Admin</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn btn-light text-sm">Log out</button>
            </form>
        </div>
    </div>
    @if ($nav)
        <nav class="mx-auto flex max-w-6xl gap-1 overflow-x-auto px-4 pb-2">
            @foreach ($nav as [$route, $label])
                <a href="{{ route($route) }}"
                   class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold {{ request()->routeIs($route) ? 'bg-ink text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</header>

<main class="mx-auto max-w-6xl px-4 py-6">
    @if ($currentAccount?->status === 'trial' && $currentAccount?->trial_ends_at)
        <div class="mb-4 rounded-xl bg-brand/40 p-3 text-sm">Free trial: {{ max(0, (int) now()->diffInDays($currentAccount->trial_ends_at, false)) }} days left.</div>
    @endif
    @if (session('status'))
        <div class="mb-4 rounded-xl bg-white p-3 text-sm shadow-sm ring-1 ring-slate-200">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
