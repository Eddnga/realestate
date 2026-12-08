@extends('layouts.app')
@section('title', $repair->title.' · RentDesk')

@php
    use App\Support\Money; use App\Enums\Role; use App\Services\MaintenanceService;
    $staff = in_array($role, [Role::Landlord, Role::Caretaker], true);
    $s = $repair->status;
    $prio = ['high' => 'Urgent', 'medium' => 'Soon', 'low' => 'Can wait'][$repair->priority] ?? ucfirst($repair->priority);
@endphp

@section('content')
<div class="mx-auto flex max-w-4xl flex-col gap-6">
    <div><flux:link :href="route('maintenance.index')" class="text-sm">← Repairs</flux:link></div>

    {{-- Header --}}
    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading size="xl">{{ $repair->title }}</flux:heading>
                <flux:text>{{ $repair->unit->code }}, {{ $repair->unit->property->name }} · {{ MaintenanceService::CATEGORIES[$repair->category] ?? ucfirst($repair->category) }} · {{ $prio }}</flux:text>
            </div>
            <x-repair-status :status="$s" class="text-sm" />
        </div>
        @if ($repair->description)
            <p class="mt-4 text-sm leading-relaxed">{{ $repair->description }}</p>
        @endif
        <div class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div><div class="text-xs text-zinc-500">Reported by</div><div class="font-medium">{{ $repair->raiser->name }}</div></div>
            <div><div class="text-xs text-zinc-500">Reported</div><div class="font-medium">{{ $repair->created_at->format('j M, H:i') }}</div></div>
            <div><div class="text-xs text-zinc-500">Caretaker</div><div class="font-medium">{{ $repair->assignee?->name ?? 'Not assigned' }}</div></div>
            <div><div class="text-xs text-zinc-500">Cost</div><div class="font-medium">{{ $repair->cost_cents ? Money::format($repair->cost_cents).($repair->charge_to === 'tenant' ? ' · tenant pays' : '') : '—' }}</div></div>
        </div>
    </div>

    {{-- What can be done now --}}
    <div class="flex flex-wrap gap-2">
        @if ($staff && in_array($s, ['open', 'assigned']))
            <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'start']) }}">@csrf<flux:button type="submit" variant="primary" icon="play">Start work</flux:button></form>
        @endif
        @if ($staff && in_array($s, ['open', 'assigned', 'in_progress']))
            <flux:modal.trigger name="resolve"><flux:button :variant="$s === 'in_progress' ? 'primary' : 'filled'" icon="check-circle">Mark fixed</flux:button></flux:modal.trigger>
        @endif
        @if ($role === Role::Landlord && $s === 'awaiting_approval')
            <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'approve']) }}">@csrf<flux:button type="submit" variant="primary" icon="check">Approve {{ Money::format($repair->cost_cents) }}</flux:button></form>
            <flux:modal.trigger name="reject"><flux:button icon="x-mark">Don't approve</flux:button></flux:modal.trigger>
        @endif
        @if (in_array($role, [Role::Tenant, Role::Landlord]) && $s === 'resolved')
            <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'confirm']) }}">@csrf<flux:button type="submit" variant="primary" icon="hand-thumb-up">{{ $role === Role::Tenant ? 'Yes, it\'s fixed' : 'Close' }}</flux:button></form>
        @endif
        @if (in_array($role, [Role::Tenant, Role::Landlord]) && in_array($s, ['resolved', 'closed']))
            <flux:modal.trigger name="reopen"><flux:button icon="arrow-path">Not fixed</flux:button></flux:modal.trigger>
        @endif
        @if ($role === Role::Landlord && ! in_array($s, ['closed', 'cancelled']) && $caretakers->isNotEmpty())
            <flux:modal.trigger name="assign"><flux:button icon="user-plus" variant="ghost">{{ $repair->assignee ? 'Reassign' : 'Assign caretaker' }}</flux:button></flux:modal.trigger>
        @endif
        @if (! in_array($s, ['closed', 'cancelled']))
            <flux:modal.trigger name="note"><flux:button icon="chat-bubble-left" variant="ghost">Add update</flux:button></flux:modal.trigger>
        @endif
        @if (($role === Role::Landlord || $repair->raised_by === auth()->id()) && in_array($s, ['open', 'assigned']))
            <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'cancel']) }}" onsubmit="return confirm('Cancel this request?')">@csrf<flux:button type="submit" icon="trash" variant="ghost">Cancel request</flux:button></form>
        @endif
    </div>

    @if ($s === 'resolved' && $role === Role::Tenant)
        <div class="rounded-xl border border-violet-300 bg-violet-50 p-4 text-sm dark:border-violet-700/60 dark:bg-violet-900/20">
            The caretaker says this is fixed. Please confirm, or tap "Not fixed". It closes by itself after {{ MaintenanceService::AUTO_CLOSE_DAYS }} days.
        </div>
    @endif

    {{-- Timeline --}}
    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg" class="mb-4">Timeline</flux:heading>
        <ol class="relative ml-3 border-s border-zinc-200 dark:border-zinc-700">
            @foreach ($repair->updates as $u)
                <li class="mb-6 ms-6 last:mb-0">
                    <span class="absolute -start-3 flex size-6 items-center justify-center rounded-full bg-white ring-4 ring-white dark:bg-zinc-800 dark:ring-zinc-800">
                        <span class="size-2.5 rounded-full {{ ['closed' => 'bg-green-600', 'resolved' => 'bg-violet-500', 'awaiting_approval' => 'bg-orange-500', 'in_progress' => 'bg-sky-500', 'cancelled' => 'bg-zinc-400'][$u->status] ?? 'bg-zinc-400' }}"></span>
                    </span>
                    <div class="flex flex-wrap items-baseline gap-x-2 text-sm">
                        <span class="font-semibold">{{ $u->user?->name ?? 'RentDesk' }}</span>
                        <span class="text-xs text-zinc-500">{{ $u->created_at->format('j M, H:i') }}</span>
                    </div>
                    @if ($u->note)<p class="mt-1 text-sm">{{ $u->note }}</p>@endif
                    @if ($u->photos)
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($u->photos as $i => $path)
                                <a href="{{ route('maintenance.photo', [$repair->id, $u->id, $i]) }}" target="_blank">
                                    <img src="{{ route('maintenance.photo', [$repair->id, $u->id, $i]) }}" alt="Photo {{ $i + 1 }}" class="size-24 rounded-lg object-cover ring-1 ring-zinc-200 dark:ring-zinc-700">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</div>

{{-- ===== Modals ===== --}}
@if ($staff)
    <flux:modal name="resolve" class="w-full max-w-md">
        <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'resolve']) }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf <input type="hidden" name="_modal" value="resolve">
            <div>
                <flux:heading size="lg">Mark as fixed</flux:heading>
                <flux:text class="mt-1">The tenant is asked to confirm.@if ($role === Role::Caretaker) Costs above {{ Money::format($limit) }} go to the landlord for approval first.@endif</flux:text>
            </div>
            <flux:input name="cost" type="number" min="0" step="1" label="Cost (KES)" placeholder="0 if nothing was spent" :value="old('cost')" />
            <div>
                <div class="mb-2 text-sm font-medium">Who pays?</div>
                <div class="flex gap-2">
                    @foreach (['landlord' => 'Landlord (repair)', 'tenant' => 'Tenant (damage)'] as $v => $l)
                        <label class="flex flex-1 cursor-pointer items-center justify-center rounded-lg border border-zinc-200 px-2 py-2 text-sm has-[:checked]:border-zinc-900 has-[:checked]:font-semibold dark:border-zinc-700 dark:has-[:checked]:border-white">
                            <input type="radio" name="charge_to" value="{{ $v }}" class="sr-only" @checked(old('charge_to', 'landlord') === $v)> {{ $l }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-zinc-500">If the tenant pays, the cost is added to their invoice.</p>
            </div>
            <flux:textarea name="note" label="What was done (optional)" rows="2">{{ old('note') }}</flux:textarea>
            <flux:input type="file" name="photos[]" multiple accept="image/*" label="Photos or receipt (optional)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Mark fixed</flux:button>
            </div>
        </form>
    </flux:modal>
@endif

@if ($role === Role::Landlord)
    <flux:modal name="reject" class="w-full max-w-md">
        <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'reject']) }}" class="flex flex-col gap-5">
            @csrf <input type="hidden" name="_modal" value="reject">
            <flux:heading size="lg">Don't approve {{ Money::format($repair->cost_cents) }}</flux:heading>
            <flux:textarea name="reason" label="Reason for the caretaker" rows="2" placeholder="e.g. Too high, get a second quote" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Don't approve</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="assign" class="w-full max-w-md">
        <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'assign']) }}" class="flex flex-col gap-5">
            @csrf <input type="hidden" name="_modal" value="assign">
            <flux:heading size="lg">Assign a caretaker</flux:heading>
            <flux:select name="caretaker_id" label="Caretaker">
                @foreach ($caretakers as $c)
                    <flux:select.option :value="$c->id" :selected="$repair->assigned_to === $c->id">{{ $c->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Assign and notify</flux:button>
            </div>
        </form>
    </flux:modal>
@endif

<flux:modal name="reopen" class="w-full max-w-md">
    <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'reopen']) }}" class="flex flex-col gap-5">
        @csrf <input type="hidden" name="_modal" value="reopen">
        <flux:heading size="lg">Not fixed?</flux:heading>
        <flux:textarea name="reason" label="What's still wrong?" rows="2" />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Reopen</flux:button>
        </div>
    </form>
</flux:modal>

<flux:modal name="note" class="w-full max-w-md">
    <form method="POST" action="{{ route('maintenance.act', [$repair->id, 'note']) }}" enctype="multipart/form-data" class="flex flex-col gap-5">
        @csrf <input type="hidden" name="_modal" value="note">
        <flux:heading size="lg">Add an update</flux:heading>
        <flux:textarea name="note" label="Update" rows="3" placeholder="e.g. Plumber coming tomorrow at 10" required>{{ old('note') }}</flux:textarea>
        <flux:input type="file" name="photos[]" multiple accept="image/*" label="Photos (optional)" />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Add update</flux:button>
        </div>
    </form>
</flux:modal>
@endsection
