<?php

namespace App\Support;

/**
 * Pola LIKE aman & portabel (MySQL, SQLite, PostgreSQL).
 *
 * Karakter escape "!" dipilih karena backslash berperilaku BERBEDA antar database
 * ("ESCAPE '\\'" sah di MySQL tetapi error di SQLite). Pakai bersama klausa ' ESCAPE \'!\''.
 */
class Like
{
    /** Klausa yang harus dipasang setelah operator LIKE. */
    public const ESCAPE = "ESCAPE '!'";

    /** "%kata%" huruf kecil dengan %, _ dan ! dari input pengguna dinetralkan. */
    public static function contains(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($term))).'%';
    }
}
