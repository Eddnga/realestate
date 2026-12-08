<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'invoice';
    protected array $auditOnly = ['status'];
    protected array $auditIgnore = ['balance_cents', 'reminders_sent'];

    public function auditLabel(): string
    {
        return ($this->lease?->unit?->code ?? '').' '.$this->period;
    }

    protected $fillable = ['lease_id', 'period', 'due_date', 'total_cents', 'balance_cents', 'status', 'reminders_sent', 'late_fee_applied_at'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'reminders_sent' => 'array', 'late_fee_applied_at' => 'datetime'];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
