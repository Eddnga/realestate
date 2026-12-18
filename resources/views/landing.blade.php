<!DOCTYPE html>
<html lang="en" class="light scroll-smooth">
@php
    use App\Support\Market;
    use App\Support\Money;
    $country = Market::get('country');
    $momo = Market::mobileMoney();
    $user = auth()->user();
    $wrap = 'mx-auto max-w-6xl px-5 sm:px-6';
@endphp
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>RentDesk · Rent collected. Houses filled.</title>
    <meta name="description" content="Rental management for landlords in {{ $country }}: rent, water and garbage billed automatically, tenants pay by {{ $momo }}, and your empty houses listed for you, live.">
    <meta property="og:title" content="RentDesk · Rent collected. Houses filled.">
    <meta property="og:description" content="Rent, water and repairs in one place. Every empty house listed, live.">
    <meta name="theme-color" content="#ffffff">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .rd-site { --b: #1a7cf2; --b-dark: #0b5bd3; --color-accent: #1a7cf2; --color-accent-content: #1a7cf2; --color-accent-foreground: #fff; }
        @keyframes rd-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        .rd-float { animation: rd-float 6s ease-in-out infinite; }
        .rd-float-2 { animation: rd-float 7s ease-in-out infinite .8s; }
        @media (prefers-reduced-motion: reduce) { .rd-float, .rd-float-2 { animation: none; } }
    </style>
</head>
<body class="rd-site bg-white font-sans text-slate-900 antialiased">

{{-- Header --}}
<header class="sticky top-0 z-40 border-b border-slate-100 bg-white/85 pt-[env(safe-area-inset-top)] backdrop-blur" x-data="{ open: false }">
    <div class="{{ $wrap }} flex h-16 items-center justify-between gap-4">
        <a href="{{ route('landing') }}" class="flex shrink-0 items-center gap-2.5">
            <x-app-logo-icon class="size-8 rounded-lg" />
            <span class="text-[17px] font-semibold tracking-tight">RentDesk</span>
        </a>
        <nav class="hidden items-center gap-7 text-sm text-slate-600 md:flex">
            <a href="#houses" class="hover:text-slate-900">Houses</a>
            <a href="#features" class="hover:text-slate-900">Features</a>
            <a href="#pricing" class="hover:text-slate-900">Pricing</a>
            <a href="#faq" class="hover:text-slate-900">FAQ</a>
        </nav>
        <div class="flex items-center gap-2 text-sm">
            @if ($user)
                <a href="{{ route('home') }}" class="rounded-full bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="hidden rounded-full px-3 py-2 font-medium text-slate-600 hover:text-slate-900 sm:inline">Log in</a>
                <a href="{{ route('register') }}" class="rounded-full bg-slate-900 px-4 py-2 font-medium whitespace-nowrap text-white hover:bg-slate-700">Start free trial</a>
            @endif
            <button type="button" class="-mr-2 flex size-10 items-center justify-center rounded-full text-slate-600 hover:bg-slate-100 md:hidden" x-on:click="open = ! open" :aria-expanded="open" aria-label="Menu">
                <svg x-show="! open" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </div>
    <div x-show="open" x-cloak x-transition.origin.top class="border-t border-slate-100 md:hidden">
        <nav class="{{ $wrap }} flex flex-col py-2 text-[15px]" x-on:click="open = false">
            <a href="#houses" class="py-2.5">Houses</a><a href="#features" class="py-2.5">Features</a>
            <a href="#pricing" class="py-2.5">Pricing</a><a href="#faq" class="py-2.5">FAQ</a>
            @unless ($user)<a href="{{ route('login') }}" class="py-2.5 font-medium text-[var(--b)]">Log in</a>@endunless
        </nav>
    </div>
</header>

<main>
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 -top-40 -z-10 h-[520px] bg-[radial-gradient(60%_60%_at_70%_30%,rgba(26,124,242,.10),transparent_70%)]"></div>
        <div class="{{ $wrap }} grid items-center gap-12 pt-14 pb-16 md:grid-cols-[1.05fr_1fr] md:pt-20 md:pb-24">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 px-3 py-1 text-xs font-medium text-slate-600">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>{{ $emptyCount }} {{ str('house')->plural($emptyCount) }} empty right now
                </span>
                <h1 class="mt-5 text-[42px] leading-[1.05] font-semibold tracking-tight sm:text-6xl">
                    Rent collected.<br><span class="text-slate-400">Houses filled.</span>
                </h1>
                <p class="mt-5 max-w-lg text-lg leading-relaxed text-slate-600">
                    RentDesk runs your rentals: rent, water and garbage billed automatically, tenants pay by {{ $momo }}, and every empty house is listed for you, live.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="rounded-full bg-[var(--b)] px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/25 hover:bg-[var(--b-dark)]">Start 14-day free trial</a>
                    <a href="{{ route('houses.index') }}" class="rounded-full border border-slate-200 px-6 py-3 text-sm font-semibold text-slate-800 hover:border-slate-300 hover:bg-slate-50">Find a house</a>
                </div>
                <p class="mt-4 text-xs text-slate-500">No card needed · Set up in minutes · Or we come and set it up for you</p>
            </div>

            {{-- Product glimpse --}}
            <div class="relative mx-auto w-full max-w-md md:max-w-none" aria-hidden="true">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-2xl shadow-slate-200/80">
                    <div class="flex items-center justify-between">
                        <div><div class="text-xs text-slate-500">December rent</div><div class="text-2xl font-semibold tracking-tight">92% collected</div></div>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">▲ 6%</span>
                    </div>
                    <div class="mt-4 flex h-24 items-end gap-2">
                        @foreach ([48, 62, 55, 70, 66, 78, 74, 88, 92] as $h)
                            <div class="flex-1 rounded-t-md {{ $loop->last ? 'bg-[var(--b)]' : 'bg-slate-100' }}" style="height: {{ $h }}%"></div>
                        @endforeach
                    </div>
                    <div class="mt-5 grid grid-cols-6 gap-1.5">
                        @foreach (range(1, 12) as $i)
                            <div class="flex aspect-square items-center justify-center rounded-lg text-[10px] font-semibold {{ in_array($i, [4, 9]) ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700' }}">{{ ['A', 'B'][intdiv($i - 1, 6)] }}{{ ($i - 1) % 6 + 1 }}</div>
                        @endforeach
                    </div>
                </div>
                <div class="rd-float absolute -top-5 -right-2 flex items-center gap-2.5 rounded-2xl border border-slate-100 bg-white px-3.5 py-2.5 shadow-xl sm:-right-6">
                    <span class="flex size-8 items-center justify-center rounded-full bg-emerald-500 text-white"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg></span>
                    <div class="text-xs"><div class="font-semibold">House B4 paid</div><div class="text-slate-500">Receipt sent</div></div>
                </div>
                <div class="rd-float-2 absolute -bottom-8 -left-2 w-56 rounded-2xl border border-slate-100 bg-white p-3 shadow-xl sm:-left-8">
                    <div class="flex items-center gap-2"><span class="rounded-full bg-emerald-500 px-2 py-0.5 text-[10px] font-semibold text-white">Empty now</span><span class="text-[10px] text-slate-400">listed automatically</span></div>
                    <div class="mt-2 text-sm font-semibold">1 Bedroom · {{ Market::get('example_area') }}</div>
                    <div class="text-xs font-semibold text-[var(--b)]">{{ Money::format(Market::get('example_rent_cents')) }}<span class="font-normal text-slate-400">/mo</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Live houses --}}
    <section id="houses" class="scroll-mt-20 border-t border-slate-100 bg-slate-50/60 py-20">
        <div class="{{ $wrap }}">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-xl">
                    <p class="text-sm font-semibold text-[var(--b)]">RentDesk Houses</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Empty right now. Really.</h2>
                    <p class="mt-3 text-slate-600">These houses come straight from landlords' records. The moment a tenant moves in, the listing disappears, so you never chase a house that was taken last month.</p>
                </div>
                <a href="{{ route('houses.index') }}" class="text-sm font-semibold text-[var(--b)] hover:underline">See all {{ $emptyCount }} houses →</a>
            </div>

            <form method="GET" action="{{ route('houses.index') }}" class="mt-8 flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-2 sm:flex-row sm:items-center">
                <select name="area" class="flex-1 rounded-xl border-0 bg-transparent px-3 py-2.5 text-sm focus:ring-0" aria-label="Area">
                    <option value="">Any area</option>
                    @foreach ($areas as $a)<option value="{{ $a->slug }}">{{ $a->label() }} ({{ $a->empty_count }})</option>@endforeach
                </select>
                <span class="hidden h-6 w-px bg-slate-200 sm:block"></span>
                <input type="number" name="max" min="0" step="500" placeholder="Max rent a month" class="flex-1 rounded-xl border-0 bg-transparent px-3 py-2.5 text-sm focus:ring-0" aria-label="Maximum rent">
                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Search</button>
            </form>

            @if ($areas->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($areas->take(8) as $a)
                        <a href="{{ route('houses.index', ['area' => $a->slug]) }}" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700 hover:border-slate-300">{{ $a->name }} <span class="text-slate-400">{{ $a->empty_count }}</span></a>
                    @endforeach
                </div>
            @endif

            @if ($houses->isNotEmpty())
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($houses as $u)@include('houses.card', ['u' => $u])@endforeach
                </div>
            @else
                <div class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-500">Houses appear here as landlords join. Check back soon.</div>
            @endif
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="scroll-mt-20 py-24">
        <div class="{{ $wrap }}">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-[var(--b)]">For landlords and caretakers</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Everything your rentals need. Nothing they don't.</h2>
            </div>
            @php
                $features = [
                    ['M3 7h18M3 12h18M3 17h10', 'Bills itself', 'Rent, water and garbage fees go on every invoice on billing day. Late fees and reminders follow automatically.'],
                    ['M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM15 15h2v2h-2zM19 19h1v1h-1zM19 15h1M15 19h1', 'Pay by QR, no login', "A QR code on every door. Tenants scan, see exactly what's due and pay by ".$momo.'.'],
                    ['M12 3v18M5 8c0-2 3-3 7-3s7 1 7 3-3 3-7 3-7 1-7 3 3 3 7 3 7-1 7-3', 'Water readings on the phone', 'Caretakers record meters monthly; unusual usage is flagged before it becomes a dispute.'],
                    ['M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z', 'Repairs that get done', 'Tenants report with photos, caretakers update, you approve costs. Nothing gets lost in WhatsApp.'],
                    ['M4 20V10M10 20V4M16 20v-7M22 20H2', 'Know your numbers', 'Collection rate, occupancy, arrears and turnover, in plain charts with plain-language insights.'],
                    ['M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z', 'Every action on record', 'Roles for landlords, caretakers and tenants, and an audit log of every change and payment.'],
                ];
            @endphp
            <div class="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($features as [$path, $title, $text])
                    <div>
                        <span class="flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
                        </span>
                        <h3 class="mt-4 font-semibold">{{ $title }}</h3>
                        <p class="mt-1.5 text-[15px] leading-relaxed text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How listings work --}}
    <section class="border-y border-slate-100 bg-slate-50/60 py-24">
        <div class="{{ $wrap }} grid gap-14 md:grid-cols-2 md:items-center">
            <div>
                <p class="text-sm font-semibold text-[var(--b)]">Free listings, built in</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Your empty houses list themselves.</h2>
                <p class="mt-4 text-slate-600">Because rent runs through RentDesk, it knows which houses are empty. No posting, no taking ads down, no fake listings. Included with every plan.</p>
            </div>
            <ol class="flex flex-col gap-4">
                @foreach ([['Tenant moves out', 'Recorded when you or your caretaker close the lease.'], ['House is listed', 'With real photos, the rent and an exact map pin, the same day.'], ['House hunters book viewings', 'Requests come to your phone and your caretaker.'], ['New tenant moves in', 'The listing disappears on its own.']] as $i => [$t, $d])
                    <li class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $i === 1 ? 'bg-[var(--b)] text-white' : 'bg-slate-100 text-slate-700' }} text-sm font-semibold">{{ $i + 1 }}</span>
                        <div><div class="font-semibold">{{ $t }}</div><div class="text-sm text-slate-600">{{ $d }}</div></div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Setup visit --}}
    <section class="py-24">
        <div class="{{ $wrap }}">
            <div class="overflow-hidden rounded-3xl bg-slate-900 px-6 py-14 text-white sm:px-12 md:grid md:grid-cols-[1.2fr_1fr] md:items-center md:gap-12">
                <div>
                    <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">We come to you.</h2>
                    <p class="mt-4 max-w-md text-slate-300">On our paid plans, the RentDesk team visits your property, sets everything up, photographs each house type and pins your gate on the map. You're live the same day.</p>
                    <a href="{{ route('register') }}" class="mt-8 inline-block rounded-full bg-white px-6 py-3 text-sm font-semibold text-slate-900 hover:bg-slate-100">Book your setup</a>
                </div>
                <ul class="mt-10 flex flex-col gap-3 md:mt-0">
                    @foreach (['Units, tenants and opening water readings entered', 'Professional photos of each unit type', 'Exact map pin and landmark directions', 'QR pay stickers on every door'] as $point)
                        <li class="flex items-center gap-3 rounded-xl bg-white/5 px-4 py-3 text-sm ring-1 ring-white/10">
                            <svg class="size-5 shrink-0 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>{{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Pricing --}}
    <section id="pricing" class="scroll-mt-20 border-t border-slate-100 py-24">
        <div class="{{ $wrap }}">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">Simple pricing</h2>
                <p class="mt-3 text-slate-600">14 days free on any plan. Listings are always included.</p>
            </div>
            <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($plans as $plan)
                    @php
                        $popular = $plan->slug === 'growth';
                        $perks = match ($plan->slug) {
                            'starter' => ['Rent, water and garbage billing', 'QR pay codes', 'Free listings with your photos'],
                            'growth' => ['Everything in Starter', 'Setup visit and photo shoot', 'WhatsApp alerts and reports'],
                            'pro' => ['Everything in Growth', 'Video walkthrough', 'Featured listings', 'Your own SMS sender name'],
                            'agency' => ['Everything in Pro', 'Many landlords, one login', 'Your own branding'],
                            default => ['Billing, payments and listings'],
                        };
                    @endphp
                    <div class="relative flex flex-col rounded-3xl border p-6 {{ $popular ? 'border-slate-900 shadow-xl shadow-slate-200' : 'border-slate-200' }}">
                        @if ($popular)<span class="absolute -top-3 left-6 rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">Most popular</span>@endif
                        <div class="font-semibold">{{ $plan->name }}</div>
                        <div class="mt-1 text-sm text-slate-500">{{ $plan->max_units ? 'Up to '.$plan->max_units.' units' : 'Any number of units' }}</div>
                        <div class="mt-5 text-3xl font-semibold tracking-tight">
                            @if ($plan->per_unit_cents){{ Money::format($plan->per_unit_cents) }}<span class="text-sm font-normal text-slate-500"> /unit /month</span>
                            @else{{ Money::format($plan->price_cents) }}<span class="text-sm font-normal text-slate-500"> /month</span>@endif
                        </div>
                        <ul class="mt-6 flex flex-1 flex-col gap-2.5 text-sm text-slate-600">
                            @foreach ($perks as $perk)
                                <li class="flex gap-2"><svg class="mt-0.5 size-4 shrink-0 text-[var(--b)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>{{ $perk }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('register') }}" class="mt-7 rounded-full py-2.5 text-center text-sm font-semibold {{ $popular ? 'bg-slate-900 text-white hover:bg-slate-700' : 'border border-slate-200 hover:bg-slate-50' }}">Start free trial</a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="scroll-mt-20 border-t border-slate-100 bg-slate-50/60 py-24">
        <div class="mx-auto max-w-3xl px-5 sm:px-6">
            <h2 class="text-center text-3xl font-semibold tracking-tight sm:text-4xl">Questions</h2>
            <div class="mt-12 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
                @foreach ([
                    ['How do tenants pay?', "By {$momo}. Each house has its own QR code: tenants scan it, see exactly what's due and pay. Payments and receipts are recorded against the right house."],
                    ['Do my tenants need the app?', 'No. Tenants can pay by QR without logging in, and get reminders and receipts by SMS. They can log in to see their statements and report repairs if they want.'],
                    ['How are listings always accurate?', "A house shows only while nobody lives in it. When you record a move-in, which you need to do to bill the tenant, the listing disappears straight away."],
                    ['Who sees my exact location?', 'You choose per property: show the gate on the map to everyone, or only the general area until you confirm a viewing.'],
                    ['What does the setup visit include?', 'Our team enters your units and tenants, photographs each unit type, drops the map pin and puts QR stickers on the doors. Included on paid plans.'],
                    ['Can my caretaker use it?', "Yes. Caretakers log in with their phone number to record water readings and repairs, and see only the properties you assign. Cash they collect waits for your approval."],
                ] as [$q, $a])
                    <details class="group px-6 py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium">
                            {{ $q }}
                            <svg class="size-5 shrink-0 text-slate-400 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                        </summary>
                        <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Closing --}}
    <section class="py-24">
        <div class="{{ $wrap }} grid gap-5 md:grid-cols-2">
            <div class="rounded-3xl border border-slate-200 p-8">
                <div class="text-sm font-semibold text-[var(--b)]">Landlords</div>
                <h3 class="mt-2 text-2xl font-semibold tracking-tight">Stop chasing rent.</h3>
                <p class="mt-2 text-slate-600">Try every feature free for 14 days.</p>
                <a href="{{ route('register') }}" class="mt-6 inline-block rounded-full bg-[var(--b)] px-6 py-3 text-sm font-semibold text-white hover:bg-[var(--b-dark)]">Start free trial</a>
            </div>
            <div class="rounded-3xl border border-slate-200 p-8">
                <div class="text-sm font-semibold text-[var(--b)]">House hunters</div>
                <h3 class="mt-2 text-2xl font-semibold tracking-tight">Only houses that are empty.</h3>
                <p class="mt-2 text-slate-600">Real photos, exact locations, free viewings.</p>
                <a href="{{ route('houses.index') }}" class="mt-6 inline-block rounded-full border border-slate-200 px-6 py-3 text-sm font-semibold hover:bg-slate-50">Find a house</a>
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-slate-100">
    <div class="{{ $wrap }} flex flex-col gap-6 py-10 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2.5">
            <x-app-logo-icon class="size-7 rounded-lg" />
            <span><b class="font-semibold text-slate-800">RentDesk</b> · Rentals, sorted. {{ $country }}.</span>
        </div>
        <nav class="flex flex-wrap gap-x-6 gap-y-2">
            <a href="{{ route('houses.index') }}" class="hover:text-slate-900">Houses</a>
            <a href="#pricing" class="hover:text-slate-900">Pricing</a>
            <a href="{{ route('login') }}" class="hover:text-slate-900">Log in</a>
            <a href="{{ route('register') }}" class="hover:text-slate-900">Free trial</a>
        </nav>
        <p>© {{ now()->year }} RentDesk</p>
    </div>
</footer>

@fluxScripts
</body>
</html>
