<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'payment';

    public function auditLabel(): string
    {
        return \App\Support\Money::format((int) $this->amount_cents).($this->mpesa_code ? ' '.$this->mpesa_code : ' '.$this->method);
    }

    protected $fillable = [
        'lease_id', 'amount_cents', 'method', 'mpesa_code', 'phone', 'account_ref',
        'status', 'matched_by', 'recorded_by', 'note', 'proof_path', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
