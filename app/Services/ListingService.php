<?php

namespace App\Services;

use App\Models\Lease;
use App\Models\ListingPhoto;
use App\Models\PlatformSetting;
use App\Models\Property;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Decides which houses are public. The rules, all checked live:
 *  - nobody lives there (no active lease), or the tenant has given notice;
 *  - the landlord has listings on for the property and the unit;
 *  - the admin hasn't hidden the unit or property, and (if approval is on) has approved the property;
 *  - the property is in an area the admin has opened;
 *  - the landlord's account is paid or on trial, and someone in it has been active recently.
 * Public pages have no account, so every query here skips the account scope and joins explicitly.
 */
class ListingService
{
    public function staleDays(): int
    {
        return max(1, (int) PlatformSetting::get('listings_stale_days'));
    }

    public function requiresApproval(): bool
    {
        return (bool) PlatformSetting::get('listings_require_approval');
    }

    /** Units that are public right now. */
    public function publicQuery(): Builder
    {
        $cutoff = now()->subDays($this->staleDays());

        return Unit::withoutGlobalScope('account')
            ->select('units.*')
            ->join('properties', 'properties.id', '=', 'units.property_id')
            ->join('areas', 'areas.id', '=', 'properties.area_id')
            ->join('accounts', 'accounts.id', '=', 'units.account_id')
            ->where('units.listing_enabled', true)
            ->whereNull('units.admin_hidden_at')
            ->where('units.rent_cents', '>', 0)
            ->where('properties.listings_enabled', true)
            ->whereNull('properties.admin_hidden_at')
            ->when($this->requiresApproval(), fn ($q) => $q->whereNotNull('properties.listing_approved_at'))
            ->where('areas.is_live', true)
            ->whereIn('accounts.status', ['trial', 'active'])
            ->whereNotExists(fn (QueryBuilder $q) => $q->from('leases')->whereColumn('leases.unit_id', 'units.id')->where('leases.status', 'active'))
            ->where(function ($q) use ($cutoff) {
                // Stale guard: a landlord or caretaker signed in, or something was done in the account, recently
                $q->where('accounts.created_at', '>=', $cutoff)
                    ->orWhereExists(fn (QueryBuilder $s) => $s->from('account_user')->join('users', 'users.id', '=', 'account_user.user_id')
                        ->whereColumn('account_user.account_id', 'accounts.id')->whereIn('account_user.role', ['landlord', 'caretaker'])
                        ->where('users.last_login_at', '>=', $cutoff))
                    ->orWhereExists(fn (QueryBuilder $s) => $s->from('audit_logs')->whereColumn('audit_logs.account_id', 'accounts.id')
                        ->whereNotNull('audit_logs.user_id')->where('audit_logs.created_at', '>=', $cutoff));
            });
    }

    public function isPublic(Unit $unit): bool
    {
        return $this->publicQuery()->where('units.id', $unit->id)->exists();
    }

    /**
     * Load what a card or page needs, without account scopes, and work out availability.
     * @param  Collection<int, Unit>  $units
     */
    public function hydrate(Collection $units): Collection
    {
        if ($units->isEmpty()) {
            return $units;
        }

        $noScope = fn ($q) => $q->withoutGlobalScope('account');
        $units->load(['property' => $noScope, 'property.area', 'unitType' => $noScope]);

        $photos = ListingPhoto::withoutGlobalScope('account')->whereIn('property_id', $units->pluck('property_id')->unique())
            ->orderBy('sort')->orderBy('id')->get()->groupBy(fn ($p) => $p->property_id.':'.($p->unit_type_id ?? 0));

        $notices = Lease::withoutGlobalScope('account')->whereIn('unit_id', $units->pluck('id'))->where('status', 'notice')
            ->get(['unit_id', 'notice_given_on', 'notice_days', 'end_date'])->keyBy('unit_id');

        return $units->each(function (Unit $u) use ($photos, $notices) {
            $own = $u->unit_type_id ? ($photos[$u->property_id.':'.$u->unit_type_id] ?? collect()) : collect();
            $u->setAttribute('photos', $own->concat($photos[$u->property_id.':0'] ?? collect())->values());

            $notice = $notices[$u->id] ?? null;
            $from = null;
            if ($notice) {
                $from = $notice->end_date ?? ($notice->notice_given_on ? $notice->notice_given_on->copy()->addDays($notice->notice_days ?: 30) : null);
            }
            $u->setAttribute('available_from', $from && $from->isFuture() ? CarbonImmutable::parse($from) : null);
            $u->setAttribute('on_notice', (bool) $notice);
            $u->setAttribute('type_name', $u->unitType?->name ?? $u->type ?? 'House');
            $u->setAttribute('deposit_display', $u->deposit_cents ?: ($u->unitType?->deposit_cents ?: $u->rent_cents));
            $u->setAttribute('is_featured', $u->featured_until && $u->featured_until->isFuture());
        });
    }

    /** Straight-line distance in km, for "near me". */
    public static function km(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }
        $r = 6371; $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }

    /**
     * Why a property's listings are or aren't public, for the landlord and admin screens.
     * @return array{state: string, label: string, problems: array<int, string>}
     */
    public function propertyStatus(Property $p, int $photoCount): array
    {
        $problems = [];
        if (! $p->area_id) $problems[] = 'Choose the area (estate) so house hunters can find it';
        if (! $p->lat || ! $p->lng) $problems[] = 'Drop the map pin at the gate';
        if (! $p->directions) $problems[] = 'Add landmark directions';
        if ($photoCount === 0) $problems[] = 'Add photos';

        if ($p->admin_hidden_at) {
            return ['state' => 'hidden_admin', 'label' => 'Hidden by RentDesk', 'problems' => $problems];
        }
        if (! $p->listings_enabled) {
            return ['state' => 'off', 'label' => 'Listings off', 'problems' => $problems];
        }
        if (! $p->area_id) {
            return ['state' => 'incomplete', 'label' => 'Not public yet', 'problems' => $problems];
        }
        if (! $p->area?->is_live) {
            return ['state' => 'area', 'label' => 'Waiting for '.$p->area->name.' to open', 'problems' => $problems];
        }
        if ($this->requiresApproval() && ! $p->listing_approved_at) {
            return ['state' => 'pending', 'label' => 'Waiting for approval', 'problems' => $problems];
        }

        return ['state' => 'live', 'label' => 'Live', 'problems' => $problems];
    }

    /** House-hunter enquiries nobody has answered in 2 days, per account: for the admin. */
    public function unresponsive(): Collection
    {
        return DB::table('listing_enquiries')->join('accounts', 'accounts.id', '=', 'listing_enquiries.account_id')
            ->where('listing_enquiries.status', 'new')->where('listing_enquiries.created_at', '<', now()->subDays(2))
            ->groupBy('accounts.id', 'accounts.name')
            ->selectRaw('accounts.id, accounts.name, count(*) as waiting, min(listing_enquiries.created_at) as oldest')
            ->orderByDesc('waiting')->get();
    }
}
