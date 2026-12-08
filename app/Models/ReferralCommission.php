<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A partner's share of one subscription payment: pending until the admin pays it out. */
class ReferralCommission extends Model
{
    use Auditable;

    protected string $auditArea = 'referral';

    /** Platform-only: referral details never appear in a landlord's audit log. */
    public function auditAccountId(): ?int
    {
        return null;
    }

    protected $fillable = ['referral_partner_id', 'account_id', 'subscription_id', 'base_cents', 'rate_bps', 'commission_cents', 'status', 'paid_at', 'paid_reference'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'referral_partner_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
