<?php

namespace App\Support;

class Mask
{
    /** "budi.santoso@gmail.com" -> "bu***@gmail.com" (untuk pesan konfirmasi di layar). */
    public static function email(?string $email): string
    {
        $email = (string) $email;
        $at = strrpos($email, '@');

        if ($at === false || $at < 1) {
            return '***';
        }

        $local = substr($email, 0, $at);
        $visible = mb_substr($local, 0, min(2, max(1, mb_strlen($local) - 1)));

        return $visible.'***'.substr($email, $at);
    }
}
