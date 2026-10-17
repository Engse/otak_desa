<?php

namespace App\Services;

use App\Support\Text;

/**
 * Embedding lokal berbasis "feature hashing" kata + trigram karakter.
 * Ini BUKAN model neural: tidak butuh jaringan/GPU, deterministik, dan cukup
 * untuk mencocokkan variasi kata ("pembangunan" ~ "membangun"). Model neural
 * (Sentence Transformers) tersedia di python/ untuk evaluasi & eksperimen -
 * lihat docs/AI_RAG.md.
 */
class EmbeddingService
{
    public function dimensions(): int
    {
        return max(32, (int) config('ai.embedding_dimensions', 256));
    }

    public function modelName(): string
    {
        return (string) config('ai.embedding_model', 'hash-ngram-256');
    }

    /** @return array<int, float> vektor ter-normalisasi L2 */
    public function embed(string $text): array
    {
        $dim = $this->dimensions();
        $vector = array_fill(0, $dim, 0.0);

        foreach (Text::tokens($text) as $token) {
            $this->add($vector, 'w:'.$token, 1.0, $dim);

            $padded = '<'.$token.'>';
            $length = mb_strlen($padded);
            for ($i = 0; $i <= $length - 3; $i++) {
                $this->add($vector, 'g:'.mb_substr($padded, $i, 3), 0.5, $dim);
            }
        }

        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));

        if ($norm > 0.0) {
            foreach ($vector as $i => $value) {
                $vector[$i] = round($value / $norm, 5);
            }
        }

        return $vector;
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $count = min(count($a), count($b));
        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;

        for ($i = 0; $i < $count; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }

        return ($na > 0.0 && $nb > 0.0) ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    /** @param  array<int, float>  $vector */
    private function add(array &$vector, string $feature, float $weight, int $dim): void
    {
        $hash = crc32($feature) & 0x7fffffff;
        $index = $hash % $dim;
        $sign = (($hash >> 16) & 1) === 1 ? 1.0 : -1.0;
        $vector[$index] += $sign * $weight;
    }
}
