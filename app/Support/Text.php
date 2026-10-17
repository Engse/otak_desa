<?php

namespace App\Support;

/**
 * Utilitas teks Bahasa Indonesia: tokenisasi, stemming ringan, kalimat,
 * waktu baca. Dipakai bersama oleh chunking, embedding, pencarian, dan
 * MockAiProvider agar hasilnya konsisten.
 */
class Text
{
    public const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'ini', 'itu', 'adalah',
        'atau', 'juga', 'akan', 'telah', 'sudah', 'belum', 'dalam', 'oleh', 'sebagai',
        'tersebut', 'para', 'serta', 'apa', 'apakah', 'siapa', 'kapan', 'dimana', 'mana',
        'mengapa', 'kenapa', 'bagaimana', 'berapa', 'saya', 'kita', 'kami', 'anda', 'tolong',
        'mohon', 'bisa', 'boleh', 'dong', 'ya', 'ada', 'adakah', 'tentang', 'mengenai',
        'bahwa', 'karena', 'agar', 'supaya', 'sebuah', 'suatu', 'desa', 'tahun', 'the', 'is',
        'a', 'of', 'dokumen', 'sebutkan', 'jelaskan', 'informasi', 'nya', 'lah', 'kah',
        'sedang', 'sangat', 'lebih', 'dapat', 'harus', 'ialah', 'yaitu', 'yakni',
        // kata pembingkai pertanyaan ("dokumen yang membahas ...") - bukan isi yang dicari
        'membahas', 'dibahas', 'bahas', 'memuat', 'berisi', 'terkait', 'berkaitan', 'menyangkut', 'tercantum', 'disebutkan', 'menyebutkan',
    ];

    /** @return array<int, string> token bersih (huruf kecil, tanpa stopword, di-stem). */
    public static function tokens(string $text, bool $stem = true): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];

        foreach ($parts as $word) {
            if (mb_strlen($word) < 2 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            $out[] = $stem ? self::stem($word) : $word;
        }

        return $out;
    }

    /** @return array<int, string> kata kunci unik dari sebuah pertanyaan. */
    public static function keywords(string $question): array
    {
        return array_values(array_unique(array_filter(
            self::tokens($question),
            fn ($t) => mb_strlen($t) >= 3 || ctype_digit($t)
        )));
    }

    /** Stemmer Indonesia sederhana: cukup untuk menyamakan "pembangunan" ~ "bangun". */
    public static function stem(string $word): string
    {
        if (ctype_digit($word) || mb_strlen($word) <= 4) {
            return $word;
        }

        foreach (['lah', 'kah', 'pun'] as $particle) {
            if (str_ends_with($word, $particle) && mb_strlen($word) - 3 >= 4) {
                $word = mb_substr($word, 0, -3);
            }
        }
        foreach (['nya', 'ku', 'mu'] as $possessive) {
            $len = mb_strlen($possessive);
            if (str_ends_with($word, $possessive) && mb_strlen($word) - $len >= 4) {
                $word = mb_substr($word, 0, -$len);
            }
        }
        foreach (['kan', 'an', 'i'] as $suffix) {
            $len = mb_strlen($suffix);
            if (str_ends_with($word, $suffix) && mb_strlen($word) - $len >= 4) {
                $word = mb_substr($word, 0, -$len);
                break;
            }
        }
        foreach (['meng', 'peng', 'meny', 'peny', 'mem', 'pem', 'men', 'pen', 'ber', 'ter', 'me', 'pe', 'di', 'ke', 'se'] as $prefix) {
            $len = mb_strlen($prefix);
            if (str_starts_with($word, $prefix) && mb_strlen($word) - $len >= 4) {
                $rest = mb_substr($word, $len);

                // Kaidah peluluhan konsonan: menetap -> tetap, pemasangan -> pasang, penyaluran -> saluran.
                if (preg_match('/^[aeiou]/', $rest)) {
                    $rest = match ($prefix) {
                        'men', 'pen' => 't'.$rest,
                        'meny', 'peny' => 's'.$rest,
                        'mem', 'pem' => 'p'.$rest,
                        default => $rest,
                    };
                }

                return $rest;
            }
        }

        return $word;
    }

    /** @return array<int, string> */
    public static function sentences(string $text): array
    {
        $text = trim(preg_replace('/[ \t]+/u', ' ', $text) ?? '');
        if ($text === '') {
            return [];
        }

        $parts = preg_split('/(?<=[.!?])\s+|\n{2,}|\n(?=[-*\d])/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn ($s) => mb_strlen($s) >= 3));
    }

    public static function plain(?string $html): string
    {
        $html = (string) $html;
        $html = preg_replace('/<(br|\/p|\/li|\/h[1-6]|\/blockquote|\/tr)\b[^>]*>/i', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    public static function excerpt(string $text, int $limit = 200): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim($lastSpace !== false && $lastSpace > $limit * 0.6 ? mb_substr($cut, 0, $lastSpace) : $cut, " ,;:.-").'…';
    }

    public static function readTime(string $plainText): int
    {
        $words = count(preg_split('/\s+/u', trim($plainText), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / 200));
    }
}
