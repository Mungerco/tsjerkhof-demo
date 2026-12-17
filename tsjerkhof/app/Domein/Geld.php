<?php

namespace App\Domein;

final class Geld
{
    public static function euro(int $centen): string
    {
        $teken = $centen < 0 ? '-' : '';

        return $teken.'€ '.number_format(abs($centen) / 100, 2, ',', '.');
    }

    /** "12,50" of "12.50" of "12" → 1250. */
    public static function centen(string|int|float $invoer): int
    {
        $s = str_replace([' ', '€'], '', (string) $invoer);
        if (str_contains($s, ',')) {
            $s = str_replace(['.', ','], ['', '.'], $s);
        }

        return (int) round(((float) $s) * 100);
    }
}
