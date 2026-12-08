@extends('layouts.app')
@section('title', 'All accounts · RentDesk')

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Landlord accounts</flux:heading>
        <flux:text>Every landlord on RentDesk, their plan and size.</flux:text>
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
                <tr><th class="px-4 py-3">Account</th><th class="px-4 py-3">Plan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Properties</th><th class="px-4 py-3 text-right">Units</th><th class="px-4 py-3 text-right">People</th><th class="px-4 py-3">Joined</th></tr>
            </thead>
            <tbody>
            @foreach ($accounts as $a)
                <tr class="border-t border-zinc-200 dark:border-zinc-700">
                    <td class="px-4 py-3 font-medium">{{ $a->name }}</td>
                    <td class="px-4 py-3">{{ $a->plan?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ in_array($a->status, ['active', 'trial']) ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' }}">{{ ucfirst($a->status) }}</span>
                        @if ($a->status === 'trial') <span class="text-xs text-zinc-500">ends {{ $a->trial_ends_at?->format('j M') }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-right">{{ $a->properties_count }}</td>
                    <td class="px-4 py-3 text-right">{{ $a->units_count }}</td>
                    <td class="px-4 py-3 text-right">{{ $a->memberships_count }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $a->created_at->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $accounts->links() }}
</div>
@endsection
