<?php

namespace App\Services;

use App\Support\Text;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Embedding Service:
 * - Driver 'hash': Vektor berbasis "feature hashing" kata + trigram karakter lokal (default, deterministik, tanpa jaringan).
 * - Driver 'ollama': Embedding neural via Ollama (opsional, model nomic-embed-text / 768 dimensi).
 */
class EmbeddingService
{
    public function driver(): string
    {
        return (string) config('ai.embedding_driver', 'hash');
    }

    public function dimensions(): int
    {
        if ($this->driver() === 'ollama') {
            return (int) config('ai.embedding_dimensions', 768);
        }

        return max(32, (int) config('ai.embedding_dimensions', 256));
    }

    public function modelName(): string
    {
        if ($this->driver() === 'ollama') {
            return (string) config('ai.ollama_embedding_model', 'nomic-embed-text');
        }

        return (string) config('ai.embedding_model', 'hash-ngram-256');
    }

    /** @return array<int, float> vektor ter-normalisasi L2 */
    public function embed(string $text): array
    {
        if ($this->driver() === 'ollama') {
            $neural = $this->embedOllama($text);
            if ($neural !== null) {
                return $neural;
            }
        }

        return $this->embedHash($text);
    }

    /**
     * Embedding neural menggunakan API Ollama.
     * Mengembalikan null bila gagal agar fallback ke hash.
     */
    private function embedOllama(string $text): ?array
    {
        try {
            $host = rtrim((string) config('ai.ollama_host', 'http://localhost:11434'), '/');
            $model = $this->modelName();

            $response = Http::timeout(10)->post("{$host}/api/embeddings", [
                'model' => $model,
                'prompt' => mb_substr($text, 0, 4000),
            ]);

            if ($response->successful()) {
                $vector = $response->json('embedding');
                if (is_array($vector) && ! empty($vector)) {
                    // Normalisasi L2
                    $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vector)));
                    if ($norm > 0.0) {
                        return array_map(fn ($v) => round($v / $norm, 5), $vector);
                    }

                    return $vector;
                }
            }
        } catch (\Throwable $e) {
            Log::channel('ai')->warning('ollama_embedding_failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Feature hashing n-gram lokal.
     */
    public function embedHash(string $text): array
    {
        // Lewat dimensions() (bukan config() langsung) agar konsisten dengan
        // dimensi yang dilaporkan service dan bisa di-override pada tes unit murni.
        $dim = max(32, $this->dimensions());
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
