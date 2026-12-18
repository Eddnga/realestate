<?php

namespace App\Support;

/** The country this install serves (config/market.php): currency, mobile money names, examples. */
class Market
{
    public static function code(): string
    {
        $code = (string) config('market.current', 'ke');

        return array_key_exists($code, config('market.markets', [])) ? $code : 'ke';
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return config('market.markets.'.static::code().'.'.$key, $default);
    }

    /** "M-Pesa or Airtel Money", "Airtel Money, MTN MoMo or Zamtel Kwacha" */
    public static function mobileMoney(): string
    {
        $names = static::get('mobile_money', ['mobile money']);
        $last = array_pop($names);

        return $names ? implode(', ', $names).' or '.$last : $last;
    }
}
