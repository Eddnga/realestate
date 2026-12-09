<div class="flex justify-between gap-4">
    <flux:text>Setup visits: enter the landlord's data, shoot each unit type and drop the map pin. Landlords can request one from their Listings page.</flux:text>
    <flux:button icon="plus" variant="primary" onclick="openModal('visit-new')">Add visit</flux:button>
</div>

<div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
    <table class="w-full text-sm">
        <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-900">
            <tr><th class="px-4 py-3">Landlord · property</th><th class="px-3 py-3">Date</th><th class="px-3 py-3">Who</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Setup</th><th class="px-3 py-3">Shoot</th><th class="px-3 py-3">Pin</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody>
        @forelse ($visits as $v)
            <tr class="border-t border-zinc-200 dark:border-zinc-700">
                <td class="px-4 py-3"><div class="font-medium">{{ $v->account?->name }}</div><div class="text-xs text-zinc-500">{{ $v->property?->name ?? 'Any property' }}</div></td>
                <td class="px-3 py-3">{{ $v->scheduled_for?->format('D j M') ?? '—' }}</td>
                <td class="px-3 py-3">{{ $v->assigned_to ?? '—' }}</td>
                <td class="px-3 py-3"><flux:badge size="sm" :color="['requested' => 'blue', 'scheduled' => 'amber', 'done' => 'green', 'cancelled' => 'zinc'][$v->status]">{{ \App\Models\OnboardingVisit::STATUSES[$v->status] }}</flux:badge></td>
                @foreach (['setup_done', 'shoot_done', 'pin_done'] as $k)<td class="px-3 py-3">{!! $v->$k ? '<span class="text-green-600">✓</span>' : '<span class="text-zinc-300">—</span>' !!}</td>@endforeach
                <td class="px-4 py-3 text-right"><flux:button size="xs" variant="ghost" onclick="openModal('visit-{{ $v->id }}')">Update</flux:button></td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-10 text-center text-zinc-500">No visits yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $visits->links() }}

@foreach (collect($visits->items())->push(null) as $v)
    <flux:modal name="visit-{{ $v?->id ?? 'new' }}" class="w-full max-w-lg">
        <form method="POST" action="{{ $v ? route('admin.listings.visits.update', $v->id) : route('admin.listings.visits.store') }}" class="flex flex-col gap-4" x-data="{ acc: '{{ $v?->account_id }}' }">
            @csrf @if ($v) @method('PUT') @endif
            <flux:heading size="lg">{{ $v ? 'Update visit' : 'Add a setup visit' }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Landlord</flux:label>
                    <select name="account_id" x-model="acc" required class="w-full rounded-lg border-zinc-200 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                        <option value="">Choose…</option>
                        @foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                    </select>
                </flux:field>
                <flux:field>
                    <flux:label>Property</flux:label>
                    <select name="property_id" class="w-full rounded-lg border-zinc-200 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                        <option value="">Any / not yet added</option>
                        @foreach ($allProperties as $p)<option value="{{ $p->id }}" x-show="acc == '{{ $p->account_id }}'" @selected($v?->property_id === $p->id)>{{ $p->name }}</option>@endforeach
                    </select>
                </flux:field>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input type="date" name="scheduled_for" label="Date" :value="$v?->scheduled_for?->toDateString()" />
                <flux:input name="assigned_to" label="Who's going" :value="$v?->assigned_to" />
                <flux:select name="status" label="Status">
                    @foreach (\App\Models\OnboardingVisit::STATUSES as $k => $l)<flux:select.option :value="$k" :selected="($v?->status ?? 'scheduled') === $k">{{ $l }}</flux:select.option>@endforeach
                </flux:select>
            </div>
            <div class="flex flex-wrap gap-6">
                <flux:checkbox name="setup_done" value="1" label="Data set up" :checked="(bool) $v?->setup_done" />
                <flux:checkbox name="shoot_done" value="1" label="Photos shot" :checked="(bool) $v?->shoot_done" />
                <flux:checkbox name="pin_done" value="1" label="Map pin dropped" :checked="(bool) $v?->pin_done" />
            </div>
            <flux:textarea name="notes" label="Notes" rows="2">{{ $v?->notes }}</flux:textarea>
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
@endforeach
