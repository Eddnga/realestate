<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white dark:bg-zinc-800">
@php
    $user = auth()->user();
    $role = $currentRole ?? null;
    $menu = collect(config('navigation.'.($role?->value ?? 'none'), []))->groupBy('group');
    $workspaceCount = $user->memberships()->count();
    // Bottom tabs on phones: the role's tabs, or the platform tabs on admin pages / for an admin with no account
    $tabs = collect(config('navigation.mobile.'.(
        request()->routeIs('admin.*') || ! $role ? ($user->is_platform_admin ? 'admin' : 'none') : $role->value
    ), []))->take(4);
@endphp

<flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
    <flux:sidebar.header>
        <x-app-logo :sidebar="true" href="{{ route('home') }}" />
        <flux:sidebar.collapse class="lg:hidden" />
    </flux:sidebar.header>

    <flux:sidebar.nav>
        @foreach ($menu as $heading => $items)
            <flux:sidebar.group :heading="$heading" class="grid">
                @foreach ($items as $item)
                    @if (isset($item['route']))
                        <flux:sidebar.item :icon="$item['icon']" :href="route($item['route'])" :current="request()->routeIs($item['route'], ...($item['also'] ?? []))">
                            {{ $item['label'] }}
                        </flux:sidebar.item>
                    @else
                        <flux:sidebar.item :icon="$item['icon']" :href="route('soon', $item['soon'])" :current="request()->is('soon/'.$item['soon'])" badge="Soon">
                            {{ $item['label'] }}
                        </flux:sidebar.item>
                    @endif
                @endforeach
            </flux:sidebar.group>
        @endforeach

        @if ($user->is_platform_admin)
            <flux:sidebar.group heading="Platform" class="grid">
                <flux:sidebar.item icon="shield-check" :href="route('admin.accounts')" :current="request()->routeIs('admin.accounts*')">All accounts</flux:sidebar.item>
                <flux:sidebar.item icon="presentation-chart-line" :href="route('admin.analytics')" :current="request()->routeIs('admin.analytics')">Platform analytics</flux:sidebar.item>
                <flux:sidebar.item icon="home-modern" :href="route('admin.listings')" :current="request()->routeIs('admin.listings*')">Listings control</flux:sidebar.item>
                <flux:sidebar.item icon="user-plus" :href="route('admin.partners')" :current="request()->routeIs('admin.partners*')">Referral partners</flux:sidebar.item>
                <flux:sidebar.item icon="clipboard-document-list" :href="route('admin.audit')" :current="request()->routeIs('admin.audit')">Audit log</flux:sidebar.item>
            </flux:sidebar.group>
        @endif
    </flux:sidebar.nav>

    <flux:spacer />

    {{-- Current account and role, like CHED Ops' "Your role" card --}}
    @if ($currentAccount ?? null)
        <div class="mx-1 hidden rounded-lg border border-zinc-200 bg-white px-3 py-2 lg:block dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-[11px] font-medium uppercase tracking-wide text-zinc-500">Your role</div>
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-green-600"></span>
                <span class="text-sm font-semibold text-zinc-800 dark:text-white">{{ $role?->label() }}</span>
            </div>
            <div class="truncate text-xs text-zinc-500">{{ $currentAccount->name }}</div>
            @if ($workspaceCount > 1)
                <flux:button size="xs" icon="arrows-right-left" :href="route('workspace.choose')" class="mt-2 w-full">Switch role</flux:button>
            @endif
        </div>
    @endif

    <flux:dropdown position="bottom" align="start" class="hidden lg:block">
        <flux:sidebar.profile :name="$user->name" :initials="$user->initials()" icon:trailing="chevrons-up-down" />
        <flux:menu>
            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                <flux:avatar :name="$user->name" :initials="$user->initials()" />
                <div class="grid flex-1 text-start text-sm leading-tight">
                    <flux:heading class="truncate">{{ $user->name }}</flux:heading>
                    <flux:text class="truncate">{{ \App\Support\Phone::display($user->phone) }}</flux:text>
                </div>
            </div>
            <flux:menu.separator />
            <flux:menu.item icon="user" :href="route('profile.edit')">Profile & password</flux:menu.item>
            <flux:menu.item icon="moon" x-data x-on:click="$flux.dark = ! $flux.dark" class="w-full cursor-pointer">
                <span x-text="$flux.dark ? 'Light theme' : 'Dark theme'">Dark theme</span>
            </flux:menu.item>
            <flux:menu.separator />
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">Log out</flux:menu.item>
            </form>
        </flux:menu>
    </flux:dropdown>
</flux:sidebar>

{{-- Phones: slim app bar (logo + profile). The menu opens from "More" in the bottom tab bar. --}}
<flux:header class="sticky top-0 z-30 border-b border-zinc-200/70 bg-white/90 backdrop-blur pt-[env(safe-area-inset-top)] lg:hidden dark:border-zinc-700 dark:bg-zinc-900/90">
    <flux:sidebar.toggle class="hidden" data-rd-menu-toggle icon="bars-2" inset="left" />
    <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2">
        <x-app-logo-icon class="size-8 rounded-lg" />
        <span class="min-w-0">
            <span class="block text-sm leading-tight font-semibold text-zinc-900 dark:text-white">RentDesk</span>
            @if ($currentAccount ?? null)<span class="block truncate text-[11px] leading-tight text-zinc-500">{{ $currentAccount->name }}</span>@endif
        </span>
    </a>
    <flux:spacer />
    <flux:dropdown position="top" align="end">
        <flux:profile :initials="$user->initials()" icon-trailing="chevron-down" />
        <flux:menu>
            <div class="px-1 py-1.5 text-sm">
                <flux:heading class="truncate">{{ $user->name }}</flux:heading>
                <flux:text class="truncate text-xs font-semibold">{{ $role?->label() }}@if ($currentAccount ?? null) · {{ $currentAccount->name }}@endif</flux:text>
            </div>
            @if ($workspaceCount > 1)
                <flux:menu.separator />
                <flux:menu.item :href="route('workspace.choose')" icon="arrows-right-left">Switch role</flux:menu.item>
            @endif
            <flux:menu.separator />
            <flux:menu.item icon="user" :href="route('profile.edit')">Profile & password</flux:menu.item>
            <flux:menu.item icon="moon" x-data x-on:click="$flux.dark = ! $flux.dark" class="w-full cursor-pointer">
                <span x-text="$flux.dark ? 'Light theme' : 'Dark theme'">Dark theme</span>
            </flux:menu.item>
            <flux:menu.separator />
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">Log out</flux:menu.item>
            </form>
        </flux:menu>
    </flux:dropdown>
</flux:header>

<flux:main class="max-lg:pb-[calc(6rem+env(safe-area-inset-bottom))]">
    @if (($currentAccount ?? null)?->status === 'trial' && $currentAccount->trial_ends_at)
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-900 dark:border-amber-700/60 dark:bg-amber-900/20 dark:text-amber-200">
            <flux:icon.sparkles variant="mini" />
            Free trial: {{ max(0, (int) now()->diffInDays($currentAccount->trial_ends_at, false)) }} days left.
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-900 dark:border-green-700/60 dark:bg-green-900/20 dark:text-green-200">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800 dark:border-red-700/60 dark:bg-red-900/20 dark:text-red-200">{{ $errors->first() }}</div>
    @endif

    @yield('content')
</flux:main>

{{-- Phones: bottom tab bar, like an app --}}
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200/80 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-8px_24px_-12px_rgba(0,0,0,.12)] backdrop-blur-lg lg:hidden dark:border-zinc-700 dark:bg-zinc-900/95" aria-label="Main">
    <div class="mx-auto grid max-w-lg" style="grid-template-columns: repeat({{ $tabs->count() + 1 }}, minmax(0, 1fr))">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs($tab['route'], ...($tab['also'] ?? [])); @endphp
            <a href="{{ route($tab['route']) }}" @if ($active) aria-current="page" @endif
               class="group flex flex-col items-center gap-1 pt-2 pb-2.5 text-[11px] font-medium transition active:scale-95 {{ $active ? 'text-zinc-900 dark:text-white' : 'text-zinc-500 dark:text-zinc-400' }}">
                <span class="flex h-8 w-14 items-center justify-center rounded-full transition {{ $active ? 'bg-zinc-900/[.07] dark:bg-white/10' : 'group-hover:bg-zinc-900/[.04]' }}">
                    <flux:icon :name="$tab['icon']" :variant="$active ? 'solid' : 'outline'" class="size-6" />
                </span>
                <span class="truncate">{{ $tab['label'] }}</span>
            </a>
        @endforeach
        <button type="button" onclick="document.querySelector('[data-rd-menu-toggle]')?.click()"
                class="group flex flex-col items-center gap-1 pt-2 pb-2.5 text-[11px] font-medium text-zinc-500 transition active:scale-95 dark:text-zinc-400">
            <span class="flex h-8 w-14 items-center justify-center rounded-full group-hover:bg-zinc-900/[.04]">
                <flux:icon.squares-2x2 class="size-6" />
            </span>
            <span>More</span>
        </button>
    </div>
</nav>

{{-- Modals: open one pre-filled (openModal('move-in', {unit_id: 5})), and reopen it if the form came back with errors --}}
<script>
    window.openModal = (name, values = {}) => {
        const form = document.querySelector(`[data-modal-form="${name}"]`);
        if (form) {
            for (const [key, value] of Object.entries(values)) {
                const field = form.querySelector(`[name="${key}"]`);
                if (field) { field.value = value; field.dispatchEvent(new Event('change', { bubbles: true })); }
            }
        }
        window.Flux?.modal(name).show();
    };
</script>
@if ($errors->any() && old('_modal'))
    <script>document.addEventListener('DOMContentLoaded', () => setTimeout(() => window.Flux?.modal(@js(old('_modal'))).show(), 60));</script>
@endif

@fluxScripts
</body>
</html>
