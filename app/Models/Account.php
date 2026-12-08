<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    protected $fillable = [
        'name', 'plan_id', 'status', 'trial_ends_at', 'renews_at',
        'sms_balance', 'repair_approval_limit_cents', 'paybill_display',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'renews_at' => 'datetime',
        ];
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
