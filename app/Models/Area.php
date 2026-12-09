<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** An estate or town house hunters search by. Platform-level; the admin opens it when it has enough houses. */
class Area extends Model
{
    use Auditable;

    protected string $auditArea = 'listing';

    protected $fillable = ['name', 'town', 'is_live', 'lat', 'lng'];

    protected function casts(): array
    {
        return ['is_live' => 'boolean', 'lat' => 'float', 'lng' => 'float'];
    }

    protected static function booted(): void
    {
        static::saving(function (Area $a) {
            if (! $a->slug || $a->isDirty(['name', 'town'])) {
                $base = Str::slug($a->name.($a->town ? ' '.$a->town : ''));
                $slug = $base; $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $a->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $a->slug = $slug;
            }
        });
    }

    public function auditAccountId(): ?int
    {
        return null;
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function label(): string
    {
        return $this->town ? "{$this->name}, {$this->town}" : $this->name;
    }
}
