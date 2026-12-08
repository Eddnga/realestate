<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// No account_id column: always reached through a Payment or Invoice, which are scoped.
class PaymentAllocation extends Model
{
    protected $fillable = ['payment_id', 'invoice_id', 'amount_cents'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
