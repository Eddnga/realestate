<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Models\Account;
use App\Models\MessageLog;
use Illuminate\Support\Facades\DB;

/**
 * Wraps the real sender: messages sent on behalf of a landlord account use that account's SMS
 * credits (one per segment). No credits left = not sent, and logged as skipped so the landlord
 * can see it. Platform messages (login codes) have no account and are always sent.
 */
class CreditedSmsSender implements SmsSender
{
    public function __construct(private SmsSender $inner) {}

    public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
    {
        if ($accountId === null) {
            return $this->inner->send($phone, $message, null, $template);
        }

        $segments = SmsSegments::count($message);

        $charged = DB::table('accounts')->where('id', $accountId)->where('sms_balance', '>=', $segments)
            ->decrement('sms_balance', $segments);

        if (! $charged) {
            MessageLog::create([
                'account_id' => $accountId, 'to' => $phone, 'channel' => 'sms', 'template' => $template,
                'body' => $message, 'status' => 'skipped', 'segments' => $segments, 'error' => 'No SMS credits left',
            ]);

            return null;
        }

        return $this->inner->send($phone, $message, $accountId, $template);
    }

    public static function balance(?Account $account): int
    {
        return (int) ($account?->fresh()?->sms_balance ?? 0);
    }
}
