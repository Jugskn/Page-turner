<?php

namespace App\Support;

class IsbnGenerator
{
    public static function isbn13(int $sequence): string
    {
        $prefix = '978';
        $body = str_pad((string) ($sequence % 1000000000), 9, '0', STR_PAD_LEFT);
        $base = $prefix.$body;
        $sum = 0;

        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $base[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        $check = (10 - ($sum % 10)) % 10;

        return $base.$check;
    }
}
