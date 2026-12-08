<?php

namespace App\Support;

use App\Models\Account;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Writes the audit trail. Use Audit::record() for actions that aren't plain model changes (logins, password
 * resets, admin renewals). Model creates/updates/deletes are recorded by the Auditable trait.
 * Auditing must never break the action itself, so failures are swallowed and reported.
 */
class Audit
{
    public static bool $enabled = true;

    /** Field names whose values are never stored, only that they changed. */
    private const SECRET = ['password', 'token', 'secret', 'hash', 'api_key', 'passkey', 'consumer_key'];

    /** Pass $accountId = Audit::PLATFORM to keep a line out of every landlord's log. */
    public const PLATFORM = 0;

    public static function record(string $action, string $description, ?Model $subject = null, array $changes = [], ?int $accountId = null, ?int $userId = null): void
    {
        if (! static::$enabled) {
            return;
        }

        try {
            AuditLog::create([
                'account_id' => $accountId === 0 ? null : ($accountId ?? static::accountFor($subject)),
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_strimwidth($description, 0, 250, '…'),
                'changes' => $changes ? static::mask($changes) : null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** A personal event (login, password change): one line in each account the person belongs to. */
    public static function forUser(\App\Models\User $user, string $action, string $description): void
    {
        $accounts = $user->memberships()->pluck('account_id')->unique();

        if ($accounts->isEmpty()) {
            static::record($action, $description, $user, accountId: static::PLATFORM, userId: $user->id);
        }

        foreach ($accounts as $accountId) {
            static::record($action, $description, $user, accountId: (int) $accountId, userId: $user->id);
        }
    }

    public static function withoutAuditing(callable $callback): mixed
    {
        $was = static::$enabled;
        static::$enabled = false;

        try {
            return $callback();
        } finally {
            static::$enabled = $was;
        }
    }

    public static function isSecret(string $field): bool
    {
        foreach (self::SECRET as $s) {
            if (str_contains($field, $s)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, array{0: mixed, 1: mixed}> $changes */
    private static function mask(array $changes): array
    {
        foreach ($changes as $field => $pair) {
            if (static::isSecret((string) $field)) {
                $changes[$field] = ['(hidden)', '(changed)'];
            }
        }

        return $changes;
    }

    private static function accountFor(?Model $subject): ?int
    {
        if ($subject && method_exists($subject, 'auditAccountId')) {
            return $subject->auditAccountId(); // e.g. referral records: platform-only, never in a landlord's log
        }

        if ($subject instanceof Account) {
            return $subject->getKey();
        }

        if ($subject && $subject->getAttribute('account_id')) {
            return (int) $subject->getAttribute('account_id');
        }

        return app(CurrentAccount::class)->id();
    }
}
