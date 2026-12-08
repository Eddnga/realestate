<?php

namespace App\Support;

/**
 * Kenyan phone numbers: accept 0712..., 712..., +254712..., 254712... (and 011... numbers)
 * and store one format: 254712345678.
 */
class Phone
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $input);

        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            $local = substr($digits, 3);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $local = substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $local = $digits;
        } else {
            return null;
        }

        // Safaricom/Airtel/Telkom mobile ranges start with 7 or 1.
        if (! in_array($local[0], ['7', '1'], true)) {
            return null;
        }

        return '254'.$local;
    }

    /** 254712345678 -> 0712 345 678 */
    public static function display(?string $phone): string
    {
        if (! $phone || strlen($phone) !== 12) {
            return (string) $phone;
        }

        $local = '0'.substr($phone, 3);

        return substr($local, 0, 4).' '.substr($local, 4, 3).' '.substr($local, 7);
    }
}
