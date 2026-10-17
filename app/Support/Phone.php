<?php

namespace App\Support;

class Phone
{
    /** Normalisasi nomor HP Indonesia: hanya digit, awalan 62/+62 diganti 0. */
    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }
}
