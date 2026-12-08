<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Models\MessageLog;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends SMS through Africa's Talking.
 * .env: AT_USERNAME, AT_API_KEY, AT_SENDER_ID (optional, your approved sender name), AT_ENV=sandbox|live
 */
class AfricasTalkingSmsSender implements SmsSender
{
    public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string
    {
        $cfg = config('services.africastalking');
        $url = ($cfg['env'] ?? 'sandbox') === 'live'
            ? 'https://api.africastalking.com/version1/messaging'
            : 'https://api.sandbox.africastalking.com/version1/messaging';

        $log = MessageLog::create([
            'account_id' => $accountId, 'to' => $phone, 'channel' => 'sms', 'template' => $template,
            'body' => $message, 'status' => 'queued', 'segments' => SmsSegments::count($message),
        ]);

        try {
            $response = Http::asForm()->acceptJson()->timeout(15)
                ->withHeaders(['apiKey' => $cfg['api_key']])
                ->post($url, array_filter([
                    'username' => $cfg['username'],
                    'to' => '+'.$phone,
                    'message' => $message,
                    'from' => $cfg['sender_id'] ?: null,
                ]));

            $recipient = $response->json('SMSMessageData.Recipients.0');
            $ok = $response->successful() && in_array($recipient['statusCode'] ?? null, [100, 101, 102], true);

            $log->update([
                'status' => $ok ? 'sent' : 'failed',
                'provider_id' => $recipient['messageId'] ?? null,
                'error' => $ok ? null : substr((string) ($recipient['status'] ?? $response->json('SMSMessageData.Message') ?? $response->body()), 0, 250),
            ]);

            return $recipient['messageId'] ?? null;
        } catch (Throwable $e) {
            $log->update(['status' => 'failed', 'error' => substr($e->getMessage(), 0, 250)]);
            report($e);

            return null;
        }
    }
}
