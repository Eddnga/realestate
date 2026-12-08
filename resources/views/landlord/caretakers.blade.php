@extends('layouts.app')
@section('title', 'Caretakers · RentDesk')

@php use App\Support\Phone; @endphp

@section('content')
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Caretakers</flux:heading>
            <flux:text>Caretakers log in with their phone number and only see the properties you assign.</flux:text>
        </div>
        <flux:modal.trigger name="add-caretaker">
            <flux:button icon="user-plus" variant="primary">Add caretaker</flux:button>
        </flux:modal.trigger>
    </div>

    <div class="grid gap-6">
        <div class="flex flex-col gap-4">
            @forelse ($memberships as $m)
                @php $mine = $assigned[$m->user_id] ?? []; @endphp
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <form method="POST" action="{{ route('landlord.caretakers.update', $m->id) }}">
                        @csrf @method('PUT')
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <flux:avatar :name="$m->user->name" :initials="$m->user->initials()" />
                                <div>
                                    <div class="font-semibold">{{ $m->user->name }}</div>
                                    <div class="text-sm text-zinc-500">{{ Phone::display($m->user->phone) }}</div>
                                </div>
                            </div>
                            <flux:button type="submit" size="sm">Save</flux:button>
                        </div>

                        <div class="mt-4 text-xs font-medium uppercase tracking-wide text-zinc-500">Properties</div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($properties as $p)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700">
                                    <input type="checkbox" name="property_ids[]" value="{{ $p->id }}" class="accent-zinc-800 dark:accent-[#ffd84a]" @checked(in_array($p->id, $mine))> {{ $p->name }}
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-4 flex flex-wrap gap-5 text-sm">
                            <label class="flex items-center gap-2"><input type="checkbox" name="add_tenants" value="1" class="accent-zinc-800 dark:accent-[#ffd84a]" @checked($m->permissions['add_tenants'] ?? false)> Can add tenants</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="record_cash" value="1" class="accent-zinc-800 dark:accent-[#ffd84a]" @checked($m->permissions['record_cash'] ?? false)> Can record cash (you approve)</label>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('landlord.caretakers.destroy', $m->id) }}" class="mt-3 border-t border-zinc-200 pt-3 text-right dark:border-zinc-700" onsubmit="return confirm(@js('Remove '.$m->user->name.'?'))">
                        @csrf @method('DELETE')
                        <flux:button type="submit" size="sm" variant="ghost" icon="trash" class="!text-red-600">Remove</flux:button>
                    </form>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-600">
                    <flux:text>No caretakers yet.</flux:text>
                    <flux:modal.trigger name="add-caretaker"><flux:button icon="user-plus" variant="primary" class="mt-3">Add caretaker</flux:button></flux:modal.trigger>
                </div>
            @endforelse
        </div>

    </div>
</div>

<flux:modal name="add-caretaker" class="w-full max-w-md">
    <form method="POST" action="{{ route('landlord.caretakers.store') }}" class="flex flex-col gap-4" data-modal-form="add-caretaker">
        @csrf
        <input type="hidden" name="_modal" value="add-caretaker">
        <div>
            <flux:heading size="lg">Add a caretaker</flux:heading>
            <flux:text class="mt-1">They get an SMS and log in with their phone number.</flux:text>
        </div>
        <flux:input name="name" label="Name" :value="old('name')" required />
        <flux:input name="phone" label="Phone" type="tel" inputmode="tel" placeholder="0712 345 678" :value="old('phone')" required />
        <div>
            <div class="mb-2 text-sm font-medium">Properties</div>
            @foreach ($properties as $p)
                <label class="flex items-center gap-2 py-1 text-sm"><input type="checkbox" name="property_ids[]" value="{{ $p->id }}" class="accent-zinc-800 dark:accent-[#ffd84a]"> {{ $p->name }}</label>
            @endforeach
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="add_tenants" value="1" class="accent-zinc-800 dark:accent-[#ffd84a]"> Can add tenants</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="record_cash" value="1" class="accent-zinc-800 dark:accent-[#ffd84a]"> Can record cash (you approve)</label>
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" icon="paper-airplane">Add and send SMS invite</flux:button>
        </div>
    </form>
</flux:modal>
@endsection
