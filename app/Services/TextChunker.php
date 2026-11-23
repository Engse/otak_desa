<?php

namespace App\Services;

use App\Support\Text;

/** Memecah teks dokumen menjadi potongan (chunk) berbasis kalimat dengan overlap. */
class TextChunker
{
    /**
     * @param  array<int, array{page:?int,text:string}>  $pages
     * @return array<int, array{page:?int,text:string}>
     */
    public function chunk(array $pages, ?int $size = null, ?int $overlap = null): array
    {
        $size = max(200, $size ?? $this->setting('ai.rag.chunk_size', 900));
        $overlap = max(0, min($overlap ?? $this->setting('ai.rag.chunk_overlap', 120), (int) floor($size / 2)));

        $chunks = [];

        foreach ($pages as $page) {
            $pageNumber = $page['page'] ?? null;
            $text = str_replace(["\r\n", "\r"], "\n", (string) $page['text']);
            $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

            $buffer = '';

            foreach (Text::sentences($text) as $sentence) {
                foreach ($this->splitLong($sentence, $size) as $piece) {
                    if ($buffer !== '' && mb_strlen($buffer) + mb_strlen($piece) + 1 > $size) {
                        $chunks[] = ['page' => $pageNumber, 'text' => trim($buffer)];
                        $buffer = $this->tail($buffer, $overlap);
                    }

                    $buffer = trim($buffer.' '.$piece);
                }
            }

            if (trim($buffer) !== '') {
                $chunks[] = ['page' => $pageNumber, 'text' => trim($buffer)];
            }
        }

        return $chunks;
    }

    /** @return array<int, string> */
    private function splitLong(string $sentence, int $size): array
    {
        if (mb_strlen($sentence) <= $size) {
            return [$sentence];
        }

        $pieces = [];
        for ($offset = 0; $offset < mb_strlen($sentence); $offset += $size) {
            $pieces[] = mb_substr($sentence, $offset, $size);
        }

        return $pieces;
    }

    /** Ekor buffer (dipotong di batas kata) sebagai awal chunk berikutnya. */
    private function tail(string $buffer, int $overlap): string
    {
        if ($overlap <= 0 || mb_strlen($buffer) <= $overlap) {
            return $overlap <= 0 ? '' : $buffer;
        }

        $tail = mb_substr($buffer, -$overlap);
        $space = mb_strpos($tail, ' ');

        return $space !== false ? trim(mb_substr($tail, $space + 1)) : $tail;
    }

    /**
     * Baca konfigurasi, dengan nilai bawaan bila dipakai di luar aplikasi Laravel
     * (mis. unit test murni yang tidak mem-boot container sehingga config() gagal).
     */
    private function setting(string $key, int $default): int
    {
        try {
            return (int) config($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}
