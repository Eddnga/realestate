<?php

namespace App\Models\Concerns;

use App\Models\Account;
use App\Support\CurrentAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Every business table carries account_id. This trait:
 *  - filters every query to the current landlord account, so data can never leak between landlords;
 *  - fills account_id automatically when a record is created;
 *  - refuses to create a record when no account is set (catches bugs early).
 *
 * Platform admin screens that must see all accounts use Model::withoutGlobalScope('account').
 */
trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope('account', function (Builder $query) {
            $accountId = app(CurrentAccount::class)->id();

            if ($accountId !== null) {
                $query->where($query->qualifyColumn('account_id'), $accountId);
            } elseif (! app()->runningInConsole() && ! auth()->user()?->is_platform_admin) {
                // A web request with no account selected sees nothing, rather than everything.
                $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (! $model->account_id) {
                $accountId = app(CurrentAccount::class)->id();

                if ($accountId === null) {
                    throw new LogicException('Cannot create '.class_basename($model).' without a current account.');
                }

                $model->account_id = $accountId;
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
