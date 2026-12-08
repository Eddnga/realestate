<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Someone who sells RentDesk and earns a share of what the landlords they bring in pay. Platform-level. */
class ReferralPartner extends Model
{
    use Auditable;

    protected string $auditArea = 'referral';

    /** Platform-only: referral details never appear in a landlord's audit log. */
    public function auditAccountId(): ?int
    {
        return null;
    }

    protected $fillable = ['name', 'phone', 'email', 'code', 'rate_bps', 'duration_months', 'status', 'notes'];

    protected function casts(): array
    {
        return ['rate_bps' => 'integer', 'duration_months' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            $p->code = $p->code ? strtoupper($p->code) : static::newCode($p->name);
        });
    }

    public static function newCode(string $name): string
    {
        $base = strtoupper(Str::limit(preg_replace('/[^A-Za-z]/', '', $name), 6, '')) ?: 'RD';
        do {
            $code = $base.random_int(10, 99);
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(ReferralCommission::class);
    }

    public function link(): string
    {
        return route('register', ['ref' => $this->code]);
    }

    public function ratePercent(): string
    {
        return rtrim(rtrim(number_format($this->rate_bps / 100, 2), '0'), '.').'%';
    }

    /** Does a payment on $account at $when still earn this partner a share? */
    public function earnsOn(Account $account, \DateTimeInterface $when): bool
    {
        if ($this->status !== 'active' || $this->rate_bps <= 0) {
            return false;
        }

        if ($this->duration_months === null) {
            return true;
        }

        $from = $account->referred_at ?? $account->created_at;

        return $from && $from->copy()->addMonthsNoOverflow($this->duration_months)->greaterThan($when);
    }
}
