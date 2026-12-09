<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'area_id', 'lat', 'lng', 'directions', 'location_mode', 'listing_description', 'amenities', 'listings_enabled',
    ];

    public const AMENITIES = ['Borehole', 'Water tank', 'Parking', 'CCTV', 'Security guard', 'Electric fence', 'Lift',
        'Backup generator', 'Wi-Fi ready', 'Balcony', 'Tiled floors', 'Garden', 'Near main road', 'Near school'];

    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'listings_enabled' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
            'listing_approved_at' => 'datetime',
            'admin_hidden_at' => 'datetime',
        ];
    }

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

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function listingPhotos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('sort')->orderBy('id');
    }

    /** Google Maps directions to the gate (no API key needed). */
    public function directionsUrl(): ?string
    {
        return $this->lat && $this->lng ? 'https://www.google.com/maps/dir/?api=1&destination='.$this->lat.','.$this->lng : null;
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
