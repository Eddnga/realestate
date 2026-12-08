<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'lease';

    public function auditLabel(): string
    {
        return $this->user?->name ?? '#'.$this->getKey();
    }

    protected $fillable = ['user_id', 'id_number', 'next_of_kin_name', 'next_of_kin_phone', 'documents'];

    protected function casts(): array
    {
        return ['documents' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class);
    }
}
