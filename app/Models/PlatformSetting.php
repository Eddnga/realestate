<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Platform-wide switches the admin controls, e.g. listing approval and the stale-listing window. */
class PlatformSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public const DEFAULTS = [
        'listings_require_approval' => false, // new properties wait for the admin before going public
        'listings_stale_days' => 30,          // hide listings of accounts with no activity for this long
    ];

    public static function get(string $key): mixed
    {
        return static::find($key)?->value ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
