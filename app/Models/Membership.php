<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** A user's role inside one landlord account (table: account_user). */
class Membership extends Pivot
{
    use Auditable;

    protected string $auditArea = 'caretaker';

    protected $table = 'account_user';

    public $incrementing = true;

    protected $fillable = ['account_id', 'user_id', 'role', 'permissions', 'invited_at'];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'invited_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roleEnum(): Role
    {
        return Role::from($this->role);
    }

    /** Caretaker switches set by the landlord: add_tenants, move_out, record_cash. Landlords can do everything. */
    public function can(string $permission): bool
    {
        if ($this->roleEnum() === Role::Landlord) {
            return true;
        }

        return (bool) ($this->permissions[$permission] ?? false);
    }

    public function auditLabel(): string
    {
        $role = $this->role instanceof Role ? $this->role->value : (string) $this->role;

        return ($this->user?->name ?? 'user #'.$this->user_id).' ('.$role.')';
    }
}
