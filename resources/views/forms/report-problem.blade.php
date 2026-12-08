{{-- Report a problem. Used by the Report a problem modal and /repairs/new. --}}
@php
    $units ??= \App\Support\FormOptions::reportableUnits();
    $categories ??= \App\Services\MaintenanceService::CATEGORIES;
    $selected ??= null;
@endphp
@if ($units->isEmpty())
    <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-600"><flux:text>There's no house you can report for.</flux:text></div>
@else
    <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5 {{ ($inModal ?? false) ? '' : 'rounded-xl border border-zinc-200 p-6 dark:border-zinc-700' }}" data-modal-form="report-problem">
        @csrf
        <input type="hidden" name="_modal" value="report-problem">

        @if ($units->count() === 1)
            <input type="hidden" name="unit_id" value="{{ $units->first()->id }}">
            <div class="text-sm"><span class="text-zinc-500">House:</span> <b>{{ $units->first()->code }}</b>, {{ $units->first()->property->name }}</div>
        @else
            <div>
                <label for="repair_unit_id" class="mb-2 block text-sm font-medium">House</label>
                <select id="repair_unit_id" name="unit_id" required class="block w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-base shadow-xs dark:border-white/10 dark:bg-white/10">
                    <option value="">Choose…</option>
                    @foreach ($units->groupBy(fn ($u) => $u->property->name) as $propertyName => $group)
                        <optgroup label="{{ $propertyName }}">
                            @foreach ($group as $u)
                                <option value="{{ $u->id }}" @selected((int) old('unit_id', $selected) === $u->id)>{{ $u->code }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('unit_id')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        @endif

        <flux:input name="title" label="What's wrong?" placeholder="e.g. Kitchen sink leaking" :value="old('title')" required />

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:select name="category" label="Type of problem">
                @foreach ($categories as $v => $l)
                    <flux:select.option :value="$v" :selected="old('category') === $v">{{ $l }}</flux:select.option>
                @endforeach
            </flux:select>
            <div>
                <div class="mb-2 text-sm font-medium">How urgent?</div>
                <div class="flex gap-2">
                    @foreach (['low' => 'Can wait', 'medium' => 'Soon', 'high' => 'Urgent'] as $v => $l)
                        <label class="flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-zinc-200 px-2 py-2 text-sm has-[:checked]:border-zinc-900 has-[:checked]:font-semibold dark:border-zinc-700 dark:has-[:checked]:border-white">
                            <input type="radio" name="priority" value="{{ $v }}" class="sr-only" @checked(old('priority', 'medium') === $v)> {{ $l }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <flux:textarea name="description" label="Details (optional)" rows="3" placeholder="Where exactly, since when, anything that makes it worse…">{{ old('description') }}</flux:textarea>

        <div>
            <flux:input type="file" name="photos[]" multiple accept="image/*" label="Photos (optional)" description="Up to 5." />
            @error('photos.*')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex justify-end gap-2">
            @if ($inModal ?? false)
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
            @else
                <flux:button :href="route('maintenance.index')" variant="ghost">Cancel</flux:button>
            @endif
            <flux:button type="submit" variant="primary" icon="paper-airplane">Send request</flux:button>
        </div>
    </form>
@endif
