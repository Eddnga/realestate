<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Account;

/**
 * Holds the landlord account and role the signed-in user is working in for this request.
 * Set by the SetCurrentAccount middleware; read by the BelongsToAccount global scope.
 */
class CurrentAccount
{
    private ?Account $account = null;
    private ?Role $role = null;

    public function set(Account $account, Role $role): void
    {
        $this->account = $account;
        $this->role = $role;
    }

    public function clear(): void
    {
        $this->account = null;
        $this->role = null;
    }

    public function account(): ?Account
    {
        return $this->account;
    }

    public function id(): ?int
    {
        return $this->account?->id;
    }

    public function role(): ?Role
    {
        return $this->role;
    }

    public function is(Role $role): bool
    {
        return $this->role === $role;
    }

    /** Run code inside an account without a signed-in user (queued jobs, M-Pesa callbacks, QR pages). */
    public function runAs(Account $account, callable $callback, Role $role = Role::Landlord): mixed
    {
        $previous = [$this->account, $this->role];
        $this->set($account, $role);

        try {
            return $callback();
        } finally {
            [$this->account, $this->role] = $previous;
        }
    }
}
