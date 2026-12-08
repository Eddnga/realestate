<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Turns what a landlord types into a list of unit labels.
 *   "A1-A6"            -> A1 A2 A3 A4 A5 A6
 *   "A1-A3, B1-B3"     -> A1 A2 A3 B1 B2 B3
 *   "101-104"          -> 101 102 103 104
 *   "Shop 1-Shop 3"    -> SHOP1 SHOP2 SHOP3
 *   "G1, G2, Penthouse"-> G1 G2 PENTHOUSE
 */
class UnitLabels
{
    public const MAX = 300;

    /** @return list<string> */
    public static function expand(string $input): array
    {
        $labels = [];

        foreach (preg_split('/[,\n;]+/', $input) as $part) {
            $part = strtoupper(preg_replace('/\s+/', '', $part));

            if ($part === '') {
                continue;
            }

            if (preg_match('/^([A-Z]*)(\d+)-\1?(\d+)$/', $part, $m)) {
                [$prefix, $from, $to] = [$m[1], (int) $m[2], (int) $m[3]];

                if ($to < $from) {
                    throw new InvalidArgumentException("\"{$part}\": the range goes backwards.");
                }

                if ($to - $from + 1 + count($labels) > self::MAX) {
                    throw new InvalidArgumentException('That is more than '.self::MAX.' units at once.');
                }

                $width = strlen($m[2]) > 1 && $m[2][0] === '0' ? strlen($m[2]) : 0; // keep 01, 02...

                foreach (range($from, $to) as $n) {
                    $labels[] = $prefix.($width ? str_pad((string) $n, $width, '0', STR_PAD_LEFT) : $n);
                }
            } elseif (preg_match('/^[A-Z0-9]{1,20}$/', $part)) {
                $labels[] = $part;
            } else {
                throw new InvalidArgumentException("\"{$part}\" isn't a unit label or a range like A1-A6.");
            }
        }

        if (count($labels) > self::MAX) {
            throw new InvalidArgumentException('That is more than '.self::MAX.' units at once.');
        }

        return array_values(array_unique($labels));
    }
}
