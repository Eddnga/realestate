@extends('layouts.app')
@section('title', 'Notices & SMS · RentDesk')

@php $audienceLabel = ['all' => 'All tenants', 'property' => 'One property', 'owing' => 'Tenants who owe']; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Notices & SMS</flux:heading>
            <flux:text>Send an SMS to all your tenants, one property, or only those who owe. Reminders and receipts go out automatically.</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:button :href="route('notices.messages')" icon="inbox-stack">All SMS sent</flux:button>
            <flux:modal.trigger name="send-notice"><flux:button icon="megaphone" variant="primary">Send a notice</flux:button></flux:modal.trigger>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="text-sm text-zinc-500">SMS credits left</div>
            <div class="mt-1 text-3xl font-bold {{ $balance < 50 ? 'text-red-600 dark:text-red-400' : '' }}">{{ number_format($balance) }}</div>
            <div class="text-xs text-zinc-500">1 credit = 1 SMS (160 characters)</div>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 sm:col-span-2 dark:border-zinc-700">
            <div class="text-sm font-medium">Automatic messages</div>
            <div class="mt-1 text-sm text-zinc-500">Invoices, rent reminders before and after the due date, receipts, repair updates and welcome messages. Change reminder days and late fees in <flux:link :href="route('settings.edit')">Settings</flux:link>.</div>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" class="mb-2">Notices sent</flux:heading>
        @forelse ($notices as $n)
            <div class="flex flex-wrap items-start justify-between gap-3 border-t border-zinc-200 py-3 text-sm first:border-t-0 dark:border-zinc-700">
                <div class="min-w-0 flex-1">
                    <div class="font-medium">{{ $n->audience === 'property' ? $n->property?->name : $audienceLabel[$n->audience] }} · {{ $n->recipients }} {{ Str::plural('tenant', $n->recipients) }}</div>
                    <div class="mt-0.5 text-zinc-600 dark:text-zinc-300">{{ $n->body }}</div>
                </div>
                <div class="text-right text-xs text-zinc-500 whitespace-nowrap">{{ $n->created_at->format('j M, H:i') }}<br>{{ $n->credits }} credits · {{ $n->sender?->name }}</div>
            </div>
        @empty
            <flux:text>No notices yet.</flux:text>
        @endforelse
    </div>
</div>

<flux:modal name="send-notice" class="w-full max-w-lg">
    <form method="POST" action="{{ route('notices.store') }}" class="flex flex-col gap-5" data-modal-form="send-notice"
          x-data="{ audience: @js(old('audience', 'all')), property: @js(old('property_id')), body: @js(old('body', '')), info: null,
                    async refresh() {
                        const q = new URLSearchParams({ audience: this.audience, property: this.property || '', body: this.body });
                        const r = await fetch(@js(route('notices.preview')) + '?' + q, { headers: { Accept: 'application/json' } });
                        this.info = r.ok ? await r.json() : null;
                    } }"
          x-init="refresh(); $watch('audience', () => refresh()); $watch('property', () => refresh()); $watch('body', Alpine.debounce(() => refresh(), 400))">
        @csrf
        <input type="hidden" name="_modal" value="send-notice">
        <div>
            <flux:heading size="lg">Send a notice</flux:heading>
            <flux:text class="mt-1">Type {name} or {unit} and each tenant's own name or house is filled in.</flux:text>
        </div>

        <div>
            <div class="mb-2 text-sm font-medium">Send to</div>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach ($audienceLabel as $v => $l)
                    <label class="flex cursor-pointer items-center justify-center rounded-lg border border-zinc-200 px-2 py-2 text-sm has-[:checked]:border-zinc-900 has-[:checked]:font-semibold dark:border-zinc-700 dark:has-[:checked]:border-white">
                        <input type="radio" name="audience" value="{{ $v }}" x-model="audience" class="sr-only"> {{ $l }}
                    </label>
                @endforeach
            </div>
            @error('audience')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div x-show="audience === 'property'" x-cloak>
            <label for="notice_property" class="mb-2 block text-sm font-medium">Property</label>
            <select id="notice_property" name="property_id" x-model="property" class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
                <option value="">Choose…</option>
                @foreach ($properties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
            </select>
            @error('property_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="notice_body" class="mb-2 block text-sm font-medium">Message</label>
            <textarea id="notice_body" name="body" rows="4" maxlength="459" x-model="body" required
                      placeholder="e.g. Hi {name}, water will be off on Saturday from 9am to 1pm for tank cleaning."
                      class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10"></textarea>
            <div class="mt-1 flex justify-between text-xs text-zinc-500">
                <span x-text="body.length + ' characters'"></span>
                <span x-show="info" x-text="info ? (info.recipients + ' tenants × ' + info.segments + ' SMS = ' + info.credits + ' credits (you have {{ $balance }})') : ''"></span>
            </div>
            @error('body')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" icon="paper-airplane">Send SMS</flux:button>
        </div>
    </form>
</flux:modal>
@if (request('new'))
    <script>document.addEventListener('DOMContentLoaded', () => setTimeout(() => openModal('send-notice'), 80));</script>
@endif
@endsection
