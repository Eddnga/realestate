<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A setup visit: onboarding, photo shoot and map pin for a landlord's property. Admin-managed. */
class OnboardingVisit extends Model
{
    use Auditable;

    protected string $auditArea = 'listing';

    public const STATUSES = ['requested' => 'Requested', 'scheduled' => 'Scheduled', 'done' => 'Done', 'cancelled' => 'Cancelled'];

    protected $fillable = ['account_id', 'property_id', 'scheduled_for', 'assigned_to', 'status', 'setup_done', 'shoot_done', 'pin_done', 'notes'];

    protected function casts(): array
    {
        return ['scheduled_for' => 'date', 'setup_done' => 'boolean', 'shoot_done' => 'boolean', 'pin_done' => 'boolean'];
    }

    public function auditAccountId(): ?int
    {
        return null;
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withoutGlobalScope('account');
    }
}
