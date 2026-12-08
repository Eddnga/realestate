@php
    use App\Support\Money;
    $statusChip = [
        'occupied' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'vacant' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200',
        'reserved' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
        'under_repair' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
    ];
@endphp
<table class="mt-2 w-full text-sm">
    <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
        <tr>
            <th class="px-4 py-3">Room</th>
            <th class="px-4 py-3">Tenant</th>
            <th class="px-4 py-3 text-right">Rent</th>
            <th class="px-4 py-3 text-right">Garbage</th>
            <th class="px-4 py-3 text-right">Balance</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3"></th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rooms as $u)
            @php $lease = $u->activeLease; $bal = $lease ? (int) ($balances[$lease->id] ?? 0) : 0; @endphp
            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                <td class="px-4 py-3"><div class="font-semibold">{{ $u->code }}</div>@if ($u->floor)<div class="text-xs text-zinc-500">Floor {{ $u->floor }}</div>@endif</td>
                <td class="px-4 py-3">
                    @if ($lease)
                        <a href="{{ route('tenants.show', $lease->tenant_id) }}" class="flex items-center gap-2 hover:underline">
                            <flux:avatar size="xs" :name="$lease->tenant->user->name" :initials="$lease->tenant->user->initials()" />
                            <span class="whitespace-nowrap">{{ $lease->tenant->user->name }}</span>
                        </a>
                    @else
                        <button type="button" onclick="openModal('move-in', {unit_id: {{ $u->id }}})" class="text-sm font-medium underline">Move in tenant</button>
                    @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    {{ Money::format($lease?->rent_cents ?? $u->rent_cents) }}
                    @if ($u->unitType && ($lease?->rent_cents ?? $u->rent_cents) !== $u->unitType->rent_cents)
                        <div class="text-[11px] text-zinc-500">type: {{ Money::format($u->unitType->rent_cents) }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">{{ Money::format($u->garbage_fee_cents) }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap {{ $bal ? 'font-semibold text-red-600 dark:text-red-400' : 'text-zinc-500' }}">{{ $lease ? Money::format($bal) : '' }}</td>
                <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {{ $statusChip[$u->status] ?? $statusChip['vacant'] }}">{{ ucfirst(str_replace('_', ' ', $u->status)) }}</span></td>
                <td class="px-4 py-3 text-right">
                    <flux:dropdown align="end">
                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Room actions" />
                        <flux:menu>
                            <flux:menu.item icon="pencil-square" :href="route('landlord.units.edit', $u->id)">Edit room</flux:menu.item>
                            @if ($lease)
                                <flux:menu.item icon="user" :href="route('tenants.show', $lease->tenant_id)">Tenant & move-out</flux:menu.item>
                            @else
                                <flux:menu.item icon="user-plus" onclick="openModal('move-in', {unit_id: {{ $u->id }}})">Move in tenant</flux:menu.item>
                                <form method="POST" action="{{ route('landlord.units.destroy', $u->id) }}" onsubmit="return confirm(@js('Delete room '.$u->code.'?'))">
                                    @csrf @method('DELETE')
                                    <flux:menu.item as="button" type="submit" icon="trash" variant="danger" class="w-full">Delete room</flux:menu.item>
                                </form>
                            @endif
                        </flux:menu>
                    </flux:dropdown>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
