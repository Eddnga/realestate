@extends('layouts.app')
@section('title', 'Caretakers · RentDesk')

@php use App\Support\Phone; @endphp

@section('content')
    <h1 class="text-3xl font-extrabold">Caretakers</h1>
    <p class="mt-1 text-slate-500">Caretakers log in with their phone number and only see the properties you assign.</p>

    <div class="mt-5 grid gap-4 lg:grid-cols-[1fr_380px]">
        <div class="space-y-3">
            @forelse ($memberships as $m)
                @php $mine = $assigned[$m->user_id] ?? []; @endphp
                <form method="POST" action="{{ route('landlord.caretakers.update', $m->id) }}" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                    @csrf @method('PUT')
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-bold">{{ $m->user->name }}</div>
                            <div class="text-sm text-slate-500">{{ Phone::display($m->user->phone) }}</div>
                        </div>
                        <button class="btn btn-light text-sm">Save</button>
                    </div>
                    <fieldset class="mt-3">
                        <legend class="label">Properties</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($properties as $p)
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                    <input type="checkbox" name="property_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, $mine))> {{ $p->name }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="mt-3 flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2"><input type="checkbox" name="add_tenants" value="1" @checked($m->permissions['add_tenants'] ?? false)> Can add tenants</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="record_cash" value="1" @checked($m->permissions['record_cash'] ?? false)> Can record cash (you approve)</label>
                    </div>
                </form>
                <form method="POST" action="{{ route('landlord.caretakers.destroy', $m->id) }}" class="-mt-1 text-right" onsubmit="return confirm(@js('Remove '.$m->user->name.'?'))">
                    @csrf @method('DELETE')
                    <button class="text-sm text-red-700 underline">Remove {{ $m->user->name }}</button>
                </form>
            @empty
                <p class="rounded-2xl bg-white p-6 text-center text-slate-500 ring-1 ring-slate-200">No caretakers yet.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('landlord.caretakers.store') }}" class="h-fit space-y-3 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            @csrf
            <h2 class="font-bold">Add a caretaker</h2>
            <div>
                <label class="label" for="name">Name</label>
                <input id="name" name="name" class="field" value="{{ old('name') }}" required>
            </div>
            <div>
                <label class="label" for="phone">Phone</label>
                <input id="phone" name="phone" class="field" inputmode="tel" placeholder="0712 345 678" value="{{ old('phone') }}" required>
                @error('phone')<p class="error">{{ $message }}</p>@enderror
            </div>
            <fieldset>
                <legend class="label">Properties</legend>
                @foreach ($properties as $p)
                    <label class="flex items-center gap-2 py-1 text-sm"><input type="checkbox" name="property_ids[]" value="{{ $p->id }}"> {{ $p->name }}</label>
                @endforeach
            </fieldset>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="add_tenants" value="1"> Can add tenants</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="record_cash" value="1"> Can record cash (you approve)</label>
            <button class="btn btn-dark w-full">Add and send SMS invite</button>
        </form>
    </div>
@endsection
