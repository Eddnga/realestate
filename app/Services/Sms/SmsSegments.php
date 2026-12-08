<?php

namespace App\Services\Sms;

/** How many SMS a message costs: 160 characters for one, 153 per part after that (GSM). */
class SmsSegments
{
    public static function count(string $message): int
    {
        $len = mb_strlen($message);

        return $len <= 160 ? 1 : (int) ceil($len / 153);
    }
}
