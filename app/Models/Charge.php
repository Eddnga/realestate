<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Charge extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'invoice';

    protected $fillable = ['lease_id', 'name', 'amount_cents', 'recurring'];

    protected function casts(): array
    {
        return ['recurring' => 'boolean'];
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }
}
