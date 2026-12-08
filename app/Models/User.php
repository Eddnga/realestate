<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /** "Jane Muthoni" -> "JM" (sidebar avatar) */
    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(Account::class)
            ->using(Membership::class)
            ->withPivot(['id', 'role', 'permissions'])
            ->withTimestamps();
    }

    /** Properties this user looks after as a caretaker (across all accounts; scope applies on Property). */
    public function caretakerProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class)->withTimestamps();
    }

    /** Every (account, role) pair this user can switch into. */
    public function workspaces(): Collection
    {
        return $this->memberships()->with('account')->get()
            ->map(fn (Membership $m) => ['membership' => $m, 'account' => $m->account, 'role' => $m->roleEnum()]);
    }

    public function membershipFor(int $accountId, Role $role): ?Membership
    {
        return $this->memberships()
            ->where('account_id', $accountId)
            ->where('role', $role->value)
            ->first();
    }

    /** Property ids this user may see inside the current account. Landlords see all. */
    public function visiblePropertyIds(Role $role): ?array
    {
        return match ($role) {
            Role::Landlord => null, // null = no restriction
            Role::Caretaker => $this->caretakerProperties()->pluck('properties.id')->all(),
            Role::Tenant => Unit::query()
                ->whereHas('leases', fn ($q) => $q->where('status', '!=', 'ended')
                    ->whereHas('tenant', fn ($t) => $t->where('user_id', $this->id)))
                ->pluck('property_id')->unique()->values()->all(),
        };
    }
}
