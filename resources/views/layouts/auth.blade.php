<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow">
    <title>{{ trim($__env->yieldContent('title')) ?: 'RentDesk' }}</title>
    <meta name="theme-color" content="#1a7cf2">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Sign-in screens are always light, whatever theme the app is set to. --}}
    <style>
        .rd-auth {
            --auth-blue: #1a7cf2;
            --auth-blue-dark: #0b5bd3;
            /* Flux buttons, links and checkboxes pick up the blue */
            --color-accent: #1a7cf2;
            --color-accent-content: #1a7cf2;
            --color-accent-foreground: #ffffff;
        }
        .rd-hero {
            background:
                radial-gradient(1200px 600px at 85% 15%, rgba(255, 255, 255, .18), transparent 60%),
                radial-gradient(900px 700px at 10% 110%, rgba(6, 60, 160, .55), transparent 60%),
                linear-gradient(135deg, #2f9bff 0%, #1a7cf2 45%, #0b5bd3 100%);
        }
        .rd-ribbons path { fill: none; stroke: #fff; stroke-linecap: round; }
        @keyframes rd-drift { 0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); } 50% { transform: translate3d(-24px, 14px, 0) rotate(-1.2deg); } }
        @keyframes rd-drift-2 { 0%, 100% { transform: translate3d(0, 0, 0); } 50% { transform: translate3d(30px, -18px, 0); } }
        @keyframes rd-rise { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }
        .rd-drift { animation: rd-drift 18s ease-in-out infinite; transform-origin: 70% 50%; }
        .rd-drift-2 { animation: rd-drift-2 22s ease-in-out infinite; }
        .rd-rise { animation: rd-rise .7s cubic-bezier(.2, .8, .2, 1) both; }
        @media (prefers-reduced-motion: reduce) { .rd-drift, .rd-drift-2, .rd-rise { animation: none; } }
    </style>
</head>
<body class="rd-auth min-h-svh bg-slate-100 font-sans text-slate-900 antialiased">
    <div class="flex min-h-svh items-stretch justify-center p-0 md:items-center md:p-8 lg:p-12">
        <div class="rd-hero relative flex w-full max-w-6xl flex-col overflow-hidden md:min-h-[640px] md:rounded-[28px] md:shadow-[0_40px_80px_-30px_rgba(11,91,211,.55)]">

            {{-- Flowing ribbons --}}
            <svg class="rd-ribbons pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <g class="rd-drift">
                    <path d="M520 760 C 640 520, 760 420, 1240 300" stroke-width="140" stroke-opacity=".07"/>
                    <path d="M600 780 C 720 560, 860 470, 1260 400" stroke-width="70" stroke-opacity=".10"/>
                    <path d="M700 800 C 820 600, 960 540, 1280 500" stroke-width="26" stroke-opacity=".16"/>
                </g>
                <g class="rd-drift-2">
                    <path d="M-60 120 C 160 60, 320 40, 560 -60" stroke-width="90" stroke-opacity=".06"/>
                    <path d="M880 -40 C 960 140, 1080 220, 1260 240" stroke-width="44" stroke-opacity=".09"/>
                    <path d="M780 720 C 900 520, 1000 380, 1060 -20" stroke-width="3" stroke-opacity=".35"/>
                    <path d="M840 720 C 960 520, 1060 380, 1120 -20" stroke-width="2" stroke-opacity=".25"/>
                </g>
            </svg>

            {{-- Top bar: one line on every screen. On phones "Free trial" moves into the card and the house link shortens. --}}
            <header class="relative z-10 flex items-center justify-between gap-3 px-5 pt-5 sm:px-6 sm:pt-6 md:px-10 md:pt-7">
                <a href="{{ route('landing') }}" class="flex shrink-0 items-center gap-2.5 text-white">
                    <x-app-logo-icon class="size-9 rounded-xl shadow-lg shadow-black/10" />
                    <span class="text-lg font-semibold tracking-tight">RentDesk</span>
                </a>
                <nav class="flex items-center gap-1 text-sm font-medium whitespace-nowrap text-white/90">
                    <a href="{{ route('houses.index') }}" class="flex items-center gap-1.5 rounded-full px-3 py-2 transition hover:bg-white/10 hover:text-white">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <span class="sm:hidden">Houses</span><span class="hidden sm:inline">Find a house</span>
                    </a>
                    <a href="{{ route('register') }}" class="hidden rounded-full px-3 py-2 transition hover:bg-white/10 hover:text-white sm:inline-flex {{ request()->routeIs('register') ? 'bg-white/15 text-white' : '' }}">Free trial</a>
                    @if (request()->routeIs('register'))
                        <a href="{{ route('login') }}" class="rounded-full bg-white px-4 py-2 font-semibold text-[var(--auth-blue)] shadow-sm transition hover:bg-white/90">Log in</a>
                    @else
                        <a href="{{ route('register') }}" class="rounded-full bg-white px-4 py-2 font-semibold text-[var(--auth-blue)] shadow-sm transition hover:bg-white/90 sm:hidden">Free trial</a>
                        <a href="{{ route('login') }}" class="hidden rounded-full px-4 py-2 transition hover:bg-white/10 hover:text-white sm:inline-flex {{ request()->routeIs('login*') ? 'bg-white/15 text-white' : '' }}">Log in</a>
                    @endif
                </nav>
            </header>

            <main class="relative z-10 flex flex-1 flex-col-reverse items-center gap-10 px-5 pt-8 pb-8 md:flex-row md:items-center md:gap-16 md:px-10 md:pb-12 lg:px-16">
                {{-- The card --}}
                <section class="rd-rise w-full max-w-[400px] shrink-0 rounded-2xl bg-white px-7 py-9 shadow-[0_30px_60px_-20px_rgba(4,40,110,.45)] sm:px-9">
                    @if (session('status'))
                        <div class="mb-5 rounded-lg bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
                    @endif
                    @yield('content')
                </section>

                {{-- The pitch --}}
                <section class="w-full text-white md:flex-1">
                    @hasSection('headline')
                        @yield('headline')
                    @else
                        <h1 class="text-[40px] leading-[1.08] font-light tracking-tight sm:text-5xl lg:text-[64px]">
                            <span class="rd-rise block font-normal" style="animation-delay:.05s">Everything</span>
                            <span class="rd-rise block text-white/75" style="animation-delay:.15s">Landlords</span>
                            <span class="rd-rise block text-white/55" style="animation-delay:.25s">&amp; Caretakers</span>
                            <span class="rd-rise block text-white/40" style="animation-delay:.35s">Need</span>
                        </h1>
                    @endif
                    <div class="rd-rise mt-8 hidden max-w-sm items-center gap-4 md:flex" style="animation-delay:.5s">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/30 backdrop-blur">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V9l8-6 8 6v12"/><path d="M10 21v-6h4v6"/></svg>
                        </span>
                        <p class="text-sm leading-relaxed text-white/80">Rent, water, garbage fees and repairs in one place. Tenants pay by QR code, and empty houses list themselves.</p>
                    </div>
                </section>
            </main>
        </div>
    </div>

    @fluxScripts
</body>
</html>
