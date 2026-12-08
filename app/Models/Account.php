<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    use Auditable;

    protected string $auditArea = 'settings';
    protected array $auditIgnore = ['sms_balance', 'referral_partner_id', 'referred_at'];

    protected $fillable = [
        'name', 'plan_id', 'status', 'trial_ends_at', 'renews_at',
        'sms_balance', 'repair_approval_limit_cents', 'paybill_display',
        'reminder_days_before', 'reminder_days_after', 'late_fee_type', 'late_fee_value', 'late_fee_after_days', 'grace_ends_at',
        'referral_partner_id', 'referred_at',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'renews_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'referred_at' => 'datetime',
        ];
    }

    public function referralPartner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->withPivot(['id', 'role', 'permissions'])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    // The relations below bypass the account global scope on purpose: they are already
    // constrained to this account by the foreign key (useful on platform admin screens).
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class)->withoutGlobalScope('account');
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->withoutGlobalScope('account');
    }

    public function mpesaCredential(): HasOne
    {
        return $this->hasOne(MpesaCredential::class)->withoutGlobalScope('account');
    }

    /** @return int[] days after the due date to send a reminder */
    public function reminderDaysAfter(): array
    {
        return collect(explode(',', (string) $this->reminder_days_after))
            ->map(fn ($d) => (int) trim($d))->filter(fn ($d) => $d > 0 && $d <= 60)->unique()->sort()->values()->all();
    }

    /** Late fee for an invoice of this size (cents), 0 when off. */
    public function lateFeeFor(int $invoiceTotalCents): int
    {
        return match ($this->late_fee_type) {
            'flat' => (int) $this->late_fee_value,
            'percent' => (int) round($invoiceTotalCents * $this->late_fee_value / 10000),
            default => 0,
        };
    }

    /** Landlords can still be paid by tenants in read-only mode, but can't add data. */
    public function isWritable(): bool
    {
        return in_array($this->status, ['trial', 'active', 'grace'], true);
    }

    public function unitLimitReached(): bool
    {
        $max = $this->plan?->max_units;

        return $max !== null && $this->units()->count() >= $max;
    }
}
