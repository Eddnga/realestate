<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A listing photo: of a unit type (all its units share it) or of the property (unit_type_id null). */
class ListingPhoto extends Model
{
    use BelongsToAccount;

    protected $fillable = ['property_id', 'unit_type_id', 'path', 'caption', 'sort'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unitType(): BelongsTo
    {
        return $this->belongsTo(UnitType::class);
    }

    public function url(): string
    {
        return route('houses.photo', $this->id);
    }
}
