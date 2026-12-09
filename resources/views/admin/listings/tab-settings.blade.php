<form method="POST" action="{{ route('admin.listings.settings') }}" class="flex max-w-xl flex-col gap-6">
    @csrf
    <flux:switch name="require_approval" value="1" :checked="$requiresApproval"
        label="Approve each property before it goes public"
        description="Useful at launch, until you trust landlords' photos and locations. Approve from the Listings tab." />
    <flux:input type="number" name="stale_days" label="Hide listings of quiet accounts after (days)" min="3" max="365" :value="$staleDays"
        description="If nobody in a landlord's account has logged in or done anything for this long, their houses stop showing, so the site never shows houses nobody is managing. Lapsed subscriptions are always hidden." />
    <div><flux:button type="submit" variant="primary">Save rules</flux:button></div>
</form>
