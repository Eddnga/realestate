<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Unit extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'property';

    protected $fillable = [
        'property_id', 'unit_type_id', 'label', 'floor', 'type', 'rent_cents', 'garbage_fee_cents',
        'deposit_cents', 'meter_no', 'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Unit $unit) {
            $unit->label = strtoupper(trim($unit->label));
            $unit->code ??= $unit->property->code_prefix.'-'.str_replace(' ', '', $unit->label);
            $unit->pay_token ??= Str::random(20);
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unitType(): BelongsTo
    {
        return $this->belongsTo(UnitType::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }

    public function activeLease(): HasOne
    {
        return $this->hasOne(Lease::class)->whereIn('status', ['active', 'notice'])->latestOfMany('start_date');
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    /** New QR link, e.g. after a tenant moves out. */
    public function resetPayToken(): void
    {
        $this->forceFill(['pay_token' => Str::random(20)])->save();
    }

    public function payUrl(): string
    {
        return route('pay.unit', $this->pay_token);
    }
}
