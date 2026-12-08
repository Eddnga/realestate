<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A kind of unit in one property (Bedsitter, 1 Bedroom...) and its standard prices. */
class UnitType extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'property';

    public const SUGGESTIONS = ['Single room', 'Bedsitter', 'Studio', '1 Bedroom', '2 Bedroom', '3 Bedroom', '4 Bedroom', 'Shop', 'Office', 'Parking'];

    protected $fillable = ['property_id', 'name', 'rent_cents', 'garbage_fee_cents', 'deposit_cents', 'description', 'sort'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }
}
