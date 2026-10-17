<?php

namespace App\Support;

/**
 * Utilitas CSV: sel yang diawali = + - @ (atau tab/CR) berpotensi dieksekusi sebagai rumus oleh
 * Excel/LibreOffice ("CSV injection"), jadi diberi awalan apostrof saat diekspor.
 */
class Csv
{
    public static function cell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$text : $text;
    }

    /** @param  array<int, mixed>  $row */
    public static function row(array $row): array
    {
        return array_map(fn ($v) => self::cell($v), $row);
    }
}
