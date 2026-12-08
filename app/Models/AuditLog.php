<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line in the audit trail. Not account-scoped by a global scope on purpose: landlord pages filter by
 * account_id explicitly, and the platform admin sees everything. Rows are never edited or deleted from the app.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /** "Payment", "Unit"... grouped for the filter dropdown. */
    public const AREAS = [
        'auth' => 'Logins & passwords',
        'caretaker' => 'Caretakers',
        'property' => 'Properties & units',
        'lease' => 'Tenants & leases',
        'invoice' => 'Invoices & charges',
        'payment' => 'Payments',
        'water' => 'Water readings',
        'maintenance' => 'Maintenance',
        'notice' => 'Notices & SMS',
        'settings' => 'Settings',
        'admin' => 'Platform admin',
        'referral' => 'Referrals',
    ];
}
