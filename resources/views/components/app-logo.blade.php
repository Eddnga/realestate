@props(['sidebar' => false])

<a {{ $attributes->merge(['class' => 'flex items-center gap-2 px-2 py-1']) }} aria-label="RentDesk home">
    <x-app-logo-icon class="{{ $sidebar ? 'size-9' : 'size-8' }}" />
    <span class="truncate text-sm font-semibold text-zinc-900 dark:text-white">RentDesk</span>
</a>
