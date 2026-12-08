<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;

/**
 * Development sender: writes the SMS to storage/logs/laravel.log and message_logs instead of sending.
 * Swap for an Africa's Talking sender in stage 4 (bind it in AppServiceProvider).
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
    {
        Log::info("SMS to {$phone}: {$message}");

        MessageLog::create([
            'account_id' => $accountId,
            'to' => $phone,
            'channel' => 'sms',
            'template' => $template,
            'body' => $message,
            'status' => 'sent',
            'segments' => SmsSegments::count($message),
        ]);

        return null;
    }
}
