<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MpesaCredential extends Model
{
    use BelongsToAccount;

    protected $fillable = [
        'environment', 'shortcode', 'shortcode_type', 'consumer_key', 'consumer_secret', 'passkey',
    ];

    protected $hidden = ['consumer_key', 'consumer_secret', 'passkey', 'callback_secret'];

    protected function casts(): array
    {
        // Encrypted with APP_KEY. Never change APP_KEY in production or these become unreadable.
        return [
            'consumer_key' => 'encrypted',
            'consumer_secret' => 'encrypted',
            'passkey' => 'encrypted',
            'urls_registered_at' => 'datetime',
            'last_tested_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (MpesaCredential $c) => $c->callback_secret ??= Str::random(40));
    }

    public function baseUrl(): string
    {
        return $this->environment === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }
}
