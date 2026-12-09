<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A house hunter flagging a listing ("already taken"...). Reviewed by the platform admin only. */
class ListingReport extends Model
{
    public const REASONS = [
        'taken' => 'The house is already taken',
        'wrong_price' => 'The price is wrong',
        'wrong_photos' => "The photos don't match",
        'wrong_location' => 'The location is wrong',
        'scam' => 'It looks like a scam',
        'other' => 'Something else',
    ];

    protected $fillable = ['account_id', 'unit_id', 'reason', 'details', 'phone', 'status', 'resolved_by', 'resolved_at', 'ip'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class)->withoutGlobalScope('account');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
