<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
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
    <script>
        // Saved houses live on this phone only (no account needed)
        window.rdSaved = {
            all() { try { return JSON.parse(localStorage.getItem('rd_saved') || '[]'); } catch (e) { return []; } },
            has(k) { return this.all().includes(k); },
            toggle(k) {
                const list = this.all(); const i = list.indexOf(k);
                i === -1 ? list.unshift(k) : list.splice(i, 1);
                try { localStorage.setItem('rd_saved', JSON.stringify(list.slice(0, 50))); } catch (e) {}
                window.dispatchEvent(new CustomEvent('rd-saved'));
                return i === -1;
            },
            url() { const l = this.all(); return @js(route('houses.index')) + '?saved=' + (l.length ? l.join(',') : 'none'); },
        };
    </script>
</head>
<body class="rd-houses min-h-svh bg-slate-50 font-sans text-slate-900 antialiased max-sm:pb-[calc(5.5rem+env(safe-area-inset-bottom))]">
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 pt-[env(safe-area-inset-top)] backdrop-blur">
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
    {{-- Phones: app-style bottom bar. A page can replace it (the house page shows "Book a viewing"). --}}
    @hasSection('bottom-bar')
        @yield('bottom-bar')
    @else
        @php
            $savedMode = request()->filled('saved');
            $nearMode = request('sort') === 'near';
            $exploreMode = request()->routeIs('houses.*') && ! $savedMode && ! $nearMode;
            $tab = 'group flex flex-col items-center gap-1 pt-2 pb-2.5 text-[11px] font-medium transition active:scale-95';
            $pill = 'flex h-8 w-14 items-center justify-center rounded-full transition';
        @endphp
        <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/80 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_-12px_rgba(15,23,42,.15)] backdrop-blur-lg sm:hidden" aria-label="Houses"
             x-data="{ count: rdSaved.all().length, locating: false }" x-on:rd-saved.window="count = rdSaved.all().length">
            <div class="grid grid-cols-4">
                <a href="{{ route('houses.index') }}" class="{{ $tab }} {{ $exploreMode ? 'text-[var(--h-blue)]' : 'text-slate-500' }}" @if ($exploreMode) aria-current="page" @endif>
                    <span class="{{ $pill }} {{ $exploreMode ? 'bg-[var(--h-blue)]/10' : '' }}"><flux:icon.magnifying-glass :variant="$exploreMode ? 'solid' : 'outline'" class="size-6" /></span>Explore
                </a>
                <button type="button" class="{{ $tab }} {{ $nearMode ? 'text-[var(--h-blue)]' : 'text-slate-500' }}"
                    x-on:click="if (! navigator.geolocation) return alert('This phone cannot share its location.'); locating = true;
                        navigator.geolocation.getCurrentPosition(p => { const u = new URL(@js(route('houses.index'))); u.searchParams.set('lat', p.coords.latitude.toFixed(5)); u.searchParams.set('lng', p.coords.longitude.toFixed(5)); u.searchParams.set('sort', 'near'); location.href = u; },
                        () => { locating = false; alert('We could not get your location. Allow location access and try again.'); })">
                    <span class="{{ $pill }} {{ $nearMode ? 'bg-[var(--h-blue)]/10' : '' }}"><flux:icon.map-pin :variant="$nearMode ? 'solid' : 'outline'" class="size-6" x-bind:class="locating && 'animate-pulse'" /></span>
                    <span x-text="locating ? 'Finding…' : 'Near me'">Near me</span>
                </button>
                <a href="#" x-on:click.prevent="location.href = rdSaved.url()" class="{{ $tab }} {{ $savedMode ? 'text-[var(--h-blue)]' : 'text-slate-500' }}">
                    <span class="{{ $pill }} relative {{ $savedMode ? 'bg-[var(--h-blue)]/10' : '' }}">
                        <flux:icon.heart :variant="$savedMode ? 'solid' : 'outline'" class="size-6" />
                        <span x-show="count" x-cloak x-text="count" class="absolute -top-0.5 right-2 min-w-4 rounded-full bg-rose-500 px-1 text-center text-[10px] leading-4 font-bold text-white"></span>
                    </span>Saved
                </a>
                <a href="{{ route('login') }}" class="{{ $tab }} text-slate-500">
                    <span class="{{ $pill }}"><flux:icon.user-circle class="size-6" /></span>Log in
                </a>
            </div>
        </nav>
    @endif

    @stack('scripts')
    @fluxScripts
</body>
</html>
