<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    use BelongsToAccount;
    use Auditable;

    protected string $auditArea = 'notice';

    public function auditLabel(): string
    {
        return 'to '.str_replace('_', ' ', (string) $this->audience);
    }

    protected $fillable = ['sent_by', 'audience', 'property_id', 'body', 'recipients', 'sent', 'credits'];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
