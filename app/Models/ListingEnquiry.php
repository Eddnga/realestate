<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A house hunter asking to view a house, from the public listing page. */
class ListingEnquiry extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'listing';
    protected array $auditOnly = ['status'];

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'viewing' => 'Viewing booked', 'closed' => 'Closed'];

    protected $fillable = ['unit_id', 'name', 'phone', 'preferred_date', 'message', 'status', 'responded_at', 'ip'];

    protected function casts(): array
    {
        return ['preferred_date' => 'date', 'responded_at' => 'datetime'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function auditLabel(): string
    {
        return 'from '.$this->name.' for '.($this->unit?->code ?? 'a house');
    }
}
