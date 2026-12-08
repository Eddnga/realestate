@extends('layouts.app')
@section('title', 'Accounts · Admin')

@section('content')
    <h1 class="text-3xl font-extrabold">Landlord accounts</h1>
    <div class="mt-5 overflow-x-auto rounded-2xl bg-white ring-1 ring-slate-200">
        <table class="w-full text-sm">
            <thead class="text-left text-slate-500">
                <tr><th class="p-3">Account</th><th class="p-3">Plan</th><th class="p-3">Status</th><th class="p-3 text-right">Properties</th><th class="p-3 text-right">Units</th><th class="p-3 text-right">People</th><th class="p-3">Joined</th></tr>
            </thead>
            <tbody>
            @foreach ($accounts as $a)
                <tr class="border-t border-slate-100">
                    <td class="p-3 font-semibold">{{ $a->name }}</td>
                    <td class="p-3">{{ $a->plan?->name ?? '—' }}</td>
                    <td class="p-3">{{ ucfirst($a->status) }}@if ($a->status === 'trial') <span class="text-slate-500">· ends {{ $a->trial_ends_at?->format('j M') }}</span>@endif</td>
                    <td class="p-3 text-right">{{ $a->properties_count }}</td>
                    <td class="p-3 text-right">{{ $a->units_count }}</td>
                    <td class="p-3 text-right">{{ $a->memberships_count }}</td>
                    <td class="p-3 whitespace-nowrap">{{ $a->created_at->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
