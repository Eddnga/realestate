<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'water';

    public function auditLabel(): string
    {
        return ($this->unit?->code ?? 'unit').' '.$this->period.' ('.$this->current.')';
    }

    protected $fillable = [
        'unit_id', 'period', 'previous', 'current', 'usage', 'rate_cents',
        'amount_cents', 'photo_path', 'recorded_by', 'status',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
