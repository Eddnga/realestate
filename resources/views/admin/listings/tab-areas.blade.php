<div class="flex justify-between gap-4">
    <flux:text>Houses only show once their area is open. Open an estate when it has enough empty houses to be worth searching; landlords can add new estates, which start closed.</flux:text>
    <flux:button icon="plus" variant="primary" onclick="openModal('area-new')">Add area</flux:button>
</div>
@error('area')<div class="text-sm text-red-600">{{ $message }}</div>@enderror

<div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
            <tr><th class="px-4 py-3">Area</th><th class="px-3 py-3 text-right">Properties</th><th class="px-3 py-3 text-right">Live listings</th><th class="px-3 py-3">Status</th><th class="px-4 py-3 text-right"></th></tr>
        </thead>
        <tbody>
        @forelse ($areas as $a)
            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                <td class="px-4 py-3 font-medium">{{ $a->label() }}</td>
                <td class="px-3 py-3 text-right">{{ $a->properties_count }}</td>
                <td class="px-3 py-3 text-right">{{ $a->live_count }}</td>
                <td class="px-3 py-3">@if ($a->is_live)<span class="font-medium text-green-700 dark:text-green-400">● Open</span>@else<span class="text-zinc-500">Closed</span>@endif</td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-1">
                        <form method="POST" action="{{ route('admin.listings.areas.toggle', $a->id) }}">@csrf<flux:button size="xs" type="submit">{{ $a->is_live ? 'Close' : 'Open' }}</flux:button></form>
                        <flux:button size="xs" variant="ghost" onclick="openModal('area-{{ $a->id }}')">Edit</flux:button>
                        @unless ($a->properties_count)
                            <form method="POST" action="{{ route('admin.listings.areas.destroy', $a->id) }}" onsubmit="return confirm('Remove this area?')">@csrf @method('DELETE')<flux:button size="xs" variant="ghost" type="submit">Remove</flux:button></form>
                        @endunless
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-10 text-center text-zinc-500">No areas yet. Add the first estate you're launching in.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@foreach ($areas->push(null) as $a)
    <flux:modal name="area-{{ $a?->id ?? 'new' }}" class="w-full max-w-md">
        <form method="POST" action="{{ $a ? route('admin.listings.areas.update', $a->id) : route('admin.listings.areas.store') }}" class="flex flex-col gap-4">
            @csrf @if ($a) @method('PUT') @endif
            <flux:heading size="lg">{{ $a ? 'Edit '.$a->name : 'Add an area' }}</flux:heading>
            <flux:input name="name" label="Estate" :value="$a?->name" placeholder="e.g. Ruaka" required />
            <flux:input name="town" label="Town or county" :value="$a?->town" placeholder="e.g. Kiambu" />
            <flux:checkbox name="is_live" value="1" label="Open: show its houses publicly" :checked="(bool) $a?->is_live" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
@endforeach
