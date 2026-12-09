<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ trim($__env->yieldContent('title')) ?: 'Empty houses to rent · RentDesk' }}</title>
    <meta name="description" content="@yield('description', 'Houses to rent that are actually empty right now. Real photos, exact locations, book a viewing.')">
    <meta name="theme-color" content="#1a7cf2">
    @hasSection('og')@yield('og')@endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .rd-houses { --h-blue: #1a7cf2; --h-blue-dark: #0b5bd3; --color-accent: #1a7cf2; --color-accent-content: #1a7cf2; --color-accent-foreground: #fff; }
        .rd-band { background: radial-gradient(900px 400px at 85% 0%, rgba(255,255,255,.18), transparent 60%), linear-gradient(135deg, #2f9bff 0%, #1a7cf2 45%, #0b5bd3 100%); }
        .rd-scroll { scrollbar-width: none; } .rd-scroll::-webkit-scrollbar { display: none; }
    </style>
    @stack('head')
</head>
<body class="rd-houses min-h-svh bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('houses.index') }}" class="flex items-center gap-2.5">
                <x-app-logo-icon class="size-8 rounded-lg" />
                <span class="font-semibold tracking-tight">RentDesk <span class="font-normal text-slate-400">Houses</span></span>
            </a>
            <nav class="flex items-center gap-1 text-sm">
                <a href="{{ route('register') }}" class="hidden rounded-full px-3 py-1.5 text-slate-600 hover:bg-slate-100 sm:inline">List your houses</a>
                <a href="{{ route('login') }}" class="rounded-full bg-slate-900 px-4 py-1.5 font-medium text-white hover:bg-slate-700">Log in</a>
            </nav>
        </div>
    </header>

    @yield('content')

    <footer class="mt-16 border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p><b class="text-slate-700">Every house here is empty right now.</b> Listings come straight from the landlord's records, so a house disappears the moment someone moves in.</p>
            <p class="shrink-0">© {{ now()->year }} RentDesk</p>
        </div>
    </footer>
    @stack('scripts')
    @fluxScripts
</body>
</html>
