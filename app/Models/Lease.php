<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lease extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'lease';

    public function auditLabel(): string
    {
        return $this->unit?->code ?? '#'.$this->getKey();
    }

    protected $fillable = [
        'unit_id', 'tenant_id', 'start_date', 'end_date', 'rent_cents', 'deposit_cents', 'deposit_refund_cents',
        'billing_day', 'opening_reading', 'closing_reading', 'notice_days', 'notice_given_on', 'status',
        'move_out_note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'notice_given_on' => 'date',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balanceCents(): int
    {
        return (int) $this->invoices()->whereNotIn('status', ['void', 'draft'])->sum('balance_cents');
    }
}
