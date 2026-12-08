@extends('layouts.app')
@section('title', 'All SMS · RentDesk')

@php
    $chip = ['sent' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300', 'delivered' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'queued' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200', 'failed' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
        'skipped' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300'];
    $kind = ['invoice' => 'Invoice', 'reminder' => 'Reminder', 'reminder_manual' => 'Reminder', 'receipt' => 'Receipt', 'notice' => 'Notice',
        'tenant_welcome' => 'Welcome', 'caretaker_invite' => 'Invite'];
@endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:link :href="route('notices.index')" class="text-sm">← Notices</flux:link>
            <flux:heading size="xl" class="mt-2">All SMS sent</flux:heading>
            <flux:text>{{ number_format($balance) }} credits left. "Skipped" means there were no credits when it was due.</flux:text>
        </div>
        <div class="flex rounded-lg border border-zinc-200 p-0.5 text-sm dark:border-zinc-700">
            @foreach ([null => 'All', 'sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped'] as $v => $l)
                <a href="{{ request()->fullUrlWithQuery(['status' => $v ?: null, 'page' => null]) }}"
                   class="rounded-md px-3 py-1.5 font-medium {{ $status == $v ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-white' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">When</th><th class="px-4 py-3">To</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Message</th><th class="px-4 py-3">Status</th></tr>
            </thead>
            <tbody>
                @forelse ($messages as $m)
                    <tr class="border-t border-zinc-200 align-top dark:border-zinc-700">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $m->created_at->format('j M, H:i') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ \App\Support\Phone::display($m->to) }}</td>
                        <td class="px-4 py-3">{{ $kind[$m->template] ?? ucfirst(str_replace('_', ' ', (string) $m->template)) }}</td>
                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $m->body }}@if ($m->error)<div class="mt-1 text-xs text-red-600">{{ $m->error }}</div>@endif</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $chip[$m->status] ?? $chip['queued'] }}">{{ ucfirst($m->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-500">No SMS yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $messages->links() }}
</div>
@endsection
