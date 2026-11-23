<?php

namespace App\Support;

/**
 * Mengukur apakah sebuah pertanyaan BENAR-BENAR "tentang" suatu topik/intent, bukan sekadar
 * kebetulan memuat satu kata kuncinya.
 *
 * Latar belakang: lapisan jawaban cepat (data terstruktur & pengetahuan umum desa) memakai
 * pencocokan kata kunci. Tanpa pengecekan ini, "Berapa anggaran pembangunan gedung olahraga?"
 * ikut tertangkap kata kunci "berapa anggaran" lalu dijawab dengan total APBDes, dan
 * "Bagaimana catatan evaluasi kinerja perangkat desa?" dijawab dengan daftar perangkat desa.
 * Pertanyaan spesifik seperti itu harus diteruskan ke RAG (dokumen) atau berakhir di pesan
 * "tidak ditemukan", bukan dijawab dengan data yang tidak ditanyakan.
 *
 * Cara kerja: ambil kata inti pertanyaan (tanpa kata tanya/penghubung umum), lalu hitung
 * berapa yang TIDAK dikenali oleh kata-kata pada kata kunci topik tersebut.
 */
class QuestionFocus
{
    /** Kata tanya, penghubung, dan kata waktu umum yang tidak membawa topik. */
    private const STOPWORDS = [
        'apa', 'apakah', 'bagaimana', 'gimana', 'gmn', 'cara', 'siapa', 'dimana', 'mana', 'kapan',
        'berapa', 'kenapa', 'mengapa', 'yang', 'dan', 'dari', 'untuk', 'pada', 'dengan', 'atau',
        'ini', 'itu', 'saya', 'kami', 'kita', 'anda', 'kamu', 'mau', 'ingin', 'tahu', 'tolong',
        'bantu', 'jelaskan', 'ceritakan', 'tentang', 'mengenai', 'soal', 'info', 'informasi',
        'saja', 'aja', 'semua', 'ada', 'tidak', 'gak', 'nggak', 'bisa', 'dong', 'sih', 'kah',
        'nih', 'deh', 'sedang', 'akan', 'sudah', 'belum', 'masih', 'oleh', 'karena', 'agar',
        'jika', 'kalau', 'bila', 'bagi', 'para', 'setiap', 'seluruh', 'sekarang', 'saat',
        'tahun', 'bulan', 'minggu', 'hari', 'mendatang', 'terbaru', 'terkini', 'terakhir', 'lalu',
        'tersedia', 'desa', 'penambangan', 'sebutkan', 'lihat', 'melihat', 'minta', 'berikan',
        'tampilkan', 'daftar',
    ];

    /**
     * Kata inti pertanyaan: huruf kecil, minimal 3 karakter, bukan angka, bukan stopword.
     *
     * @return array<int, string>
     */
    public static function contentTokens(string $question): array
    {
        $tokens = [];

        foreach (self::split($question) as $word) {
            if (mb_strlen($word) < 3 || ctype_digit($word) || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[$word] = $word;
        }

        return array_values($tokens);
    }

    /**
     * Kata inti pertanyaan yang tidak dikenali oleh kata kunci topik.
     * Sebuah kata dianggap dikenali bila sama dengan, memuat, atau termuat dalam kata pada kata kunci.
     *
     * @param  array<int, string>  $keywords
     * @return array<int, string>
     */
    public static function uncovered(string $question, array $keywords): array
    {
        $keywordWords = [];
        foreach ($keywords as $keyword) {
            foreach (self::split($keyword) as $word) {
                if (mb_strlen($word) >= 3) {
                    $keywordWords[$word] = $word;
                }
            }
        }

        $uncovered = [];
        foreach (self::contentTokens($question) as $token) {
            foreach ($keywordWords as $word) {
                if (str_contains($token, $word) || str_contains($word, $token)) {
                    continue 2;
                }
            }
            $uncovered[] = $token;
        }

        return $uncovered;
    }

    /**
     * @param  array<int, string>  $keywords  seluruh kata kunci milik topik/intent
     * @param  int  $maxUncovered  jumlah kata inti asing yang masih ditoleransi
     */
    public static function isFocused(string $question, array $keywords, int $maxUncovered = 0): bool
    {
        return count(self::uncovered($question, $keywords)) <= $maxUncovered;
    }

    /** @return array<int, string> */
    private static function split(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
