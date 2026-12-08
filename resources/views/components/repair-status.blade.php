@props(['status'])
@php
    $tone = [
        'open' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200',
        'assigned' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200',
        'in_progress' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
        'awaiting_approval' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
        'resolved' => 'bg-violet-100 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300',
        'closed' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'cancelled' => 'bg-zinc-100 text-zinc-500 line-through dark:bg-zinc-700 dark:text-zinc-400',
    ][$status] ?? 'bg-zinc-100 text-zinc-700';
@endphp
<span {{ $attributes->merge(['class' => "rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {$tone}"]) }}>{{ \App\Services\MaintenanceService::STATUSES[$status] ?? ucfirst($status) }}</span>
