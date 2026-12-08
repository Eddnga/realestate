<?php

namespace App\Services;

use App\Contracts\SmsSender;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

/** Six-digit login codes by SMS: valid 5 minutes, 5 tries, one at a time per phone. */
class OtpService
{
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;

    public function __construct(private SmsSender $sms) {}

    public function send(string $phone): void
    {
        OtpCode::where('phone', $phone)->whereNull('used_at')->update(['used_at' => now()]);

        $code = (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $this->sms->send($phone, "Your RentDesk login code is {$code}. It expires in ".self::TTL_MINUTES.' minutes. Never share it.', template: 'otp');
    }

    public function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['used_at' => now()]);

        return true;
    }
}
