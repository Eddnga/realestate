<?php

namespace App\Support;

/** All money is stored as integer cents of the install's currency (KES in Kenya, ZMW in Zambia: see config/market.php). */
class Money
{
    public static function toCents(string|int|float|null $kes): int
    {
        if ($kes === null || $kes === '') {
            return 0;
        }

        return (int) round(((float) str_replace(',', '', (string) $kes)) * 100);
    }

    public static function format(int $cents, bool $withCurrency = true): string
    {
        $kes = $cents / 100;
        $text = number_format($kes, fmod($kes, 1.0) === 0.0 ? 0 : 2);

        return $withCurrency ? Market::get('currency_prefix', 'KES ').$text : $text;
    }
}
