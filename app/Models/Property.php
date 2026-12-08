<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Property extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'property';

    protected $fillable = [
        'name', 'code_prefix', 'location', 'type', 'photo_path',
        'water_rate_cents', 'water_min_charge_cents', 'missing_reading_rule',
    ];

    protected static function booted(): void
    {
        static::creating(function (Property $property) {
            $property->code_prefix = strtoupper($property->code_prefix);
            $property->qr_token ??= Str::random(16);
        });
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function unitTypes(): HasMany
    {
        return $this->hasMany(UnitType::class)->orderBy('sort')->orderBy('rent_cents');
    }

    public function caretakers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /** Limit to the properties a caretaker/tenant is allowed to see; null ids = all. */
    public function scopeVisible(Builder $query, ?array $ids): Builder
    {
        return $ids === null ? $query : $query->whereIn('id', $ids);
    }
}
