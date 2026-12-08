{{-- Add/edit partner fields. $partner is null when adding. --}}
<flux:input name="name" label="Name" :value="old('name', $partner?->name)" required />
<div class="grid gap-4 sm:grid-cols-2">
    <flux:input name="phone" label="Phone" type="tel" placeholder="0712 345 678" :value="old('phone', $partner?->phone ? \App\Support\Phone::display($partner->phone) : '')" />
    <flux:input name="email" label="Email" type="email" :value="old('email', $partner?->email)" />
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <flux:input name="rate" label="Rev share (%)" type="number" step="0.01" min="0" max="100" :value="old('rate', $partner ? $partner->rate_bps / 100 : 20)" description="Of every subscription payment." required />
    <flux:input name="duration_months" label="Earns for (months)" type="number" min="1" max="120" :value="old('duration_months', $partner?->duration_months)" description="From signup. Empty = for as long as they pay." />
</div>
<flux:input name="code" label="Referral code" class="uppercase" :value="old('code', $partner?->code)" :description="$partner ? 'Changing it breaks links already shared.' : 'Leave empty to make one.'" />
@if ($partner)
    <flux:select name="status" label="Status">
        <flux:select.option value="active" :selected="$partner->status === 'active'">Active: earns on payments</flux:select.option>
        <flux:select.option value="paused" :selected="$partner->status === 'paused'">Paused: earns nothing new</flux:select.option>
    </flux:select>
@endif
<flux:textarea name="notes" label="Notes" rows="2" :value="old('notes', $partner?->notes)" placeholder="e.g. M-Pesa number for payouts, region they cover" />
