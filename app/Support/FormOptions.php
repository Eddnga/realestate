<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Unit;
use Illuminate\Support\Collection;

/**
 * Choices for the create modals (move in, record payment, report a problem), limited to
 * what the signed-in person may see. Used by the shared form partials in resources/views/forms.
 */
class FormOptions
{
    private static function ids(): ?array
    {
        $role = app(CurrentAccount::class)->role();

        return $role ? auth()->user()->visiblePropertyIds($role) : [];
    }

    public static function vacantUnits(): Collection
    {
        $ids = self::ids();

        return Unit::with('property')->whereIn('status', ['vacant', 'reserved'])
            ->when($ids !== null, fn ($q) => $q->whereIn('property_id', $ids))
            ->orderBy('code')->get();
    }

    /** @return array{0: Collection, 1: Collection} leases and their balances */
    public static function payableLeases(): array
    {
        $ids = self::ids();

        $leases = Lease::with('unit.property', 'tenant.user')->whereIn('status', ['active', 'notice'])
            ->when($ids !== null, fn ($q) => $q->whereHas('unit', fn ($u) => $u->whereIn('property_id', $ids)))
            ->get()->sortBy(fn ($l) => $l->unit->code)->values();

        $balances = Invoice::whereIn('lease_id', $leases->pluck('id'))->whereIn('status', ['open', 'partial'])
            ->groupBy('lease_id')->selectRaw('lease_id, SUM(balance_cents) as bal')->pluck('bal', 'lease_id');

        return [$leases, $balances];
    }

    public static function reportableUnits(): Collection
    {
        $role = app(CurrentAccount::class)->role();
        $userId = auth()->id();

        return Unit::with('property')
            ->when($role === Role::Tenant, fn ($q) => $q->whereIn('id', Lease::whereIn('status', ['active', 'notice'])
                ->whereHas('tenant', fn ($t) => $t->where('user_id', $userId))->pluck('unit_id')))
            ->when($role === Role::Caretaker, fn ($q) => $q->whereIn('property_id', self::ids()))
            ->orderBy('code')->get();
    }
}
