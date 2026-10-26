<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\Document;
use App\Models\DocumentChunk;
use App\Support\Text;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * AI Desa - RAG (Retrieval Augmented Generation) yang JUJUR dan TERBATAS HAK AKSES.
 *
 * Alur: pertanyaan -> retrieval hibrida (BM25 + vektor hash n-gram) HANYA atas
 * dokumen yang boleh diakses role penanya -> context filtering (ambang
 * relevansi, cakupan istilah berbobot IDF, kecocokan tahun) -> AiProvider
 * (Mock/LLM) merangkai jawaban dari potongan yang lolos -> jawaban + sumber
 * (dokumen, tahun, kategori, halaman). Bila tidak ada potongan yang lolos,
 * jawabannya selalu kalimat "tidak ditemukan" - tidak pernah mengarang.
 */
class RagService
{
    public const NOT_FOUND_MESSAGE = 'Saya tidak menemukan informasi tersebut pada dokumen yang tersedia.';

    public function __construct(
        private AiProviderInterface $ai,
        private EmbeddingService $embeddings,
    ) {
    }

    /**
     * @param  string  $role  'public' | 'staff' | 'kades' - HARUS dari sesi server, bukan input klien.
     * @param  array<int, array{role:string,message:string}>  $history  riwayat percakapan untuk konteks multi-turn.
     * @return array{reply:string,sources:array<int,array<string,mixed>>,found:bool,confidence:?float,provider:string,latency_ms:int}
     */
    public function answer(string $question, string $role, ?int $userId = null, array $history = []): array
    {
        $started = microtime(true);
        $question = trim($question);
        $hits = $this->retrieve($question, $role);

        $result = $this->notFound();

        if ($hits->isNotEmpty()) {
            $passages = $hits->map(fn ($h) => [
                'title' => $h['document']->title,
                'text' => $h['chunk']->content,
                'page' => $h['chunk']->page_number,
                'year' => $this->yearOf($h['document']),
            ])->values()->all();

            // Gunakan multi-turn jika ada history, fallback ke single-turn
            $reply = empty($history)
                ? $this->ai->answerQuestion($question, $passages)
                : $this->ai->answerQuestionWithHistory($question, $passages, $history);

            if ($reply !== null && trim($reply) !== '') {
                $result = [
                    'reply' => $reply,
                    'sources' => $this->sources($hits, $role),
                    'found' => true,
                    'confidence' => round((float) $hits->first()['score'], 2),
                ];
            }
        }

        $latency = (int) round((microtime(true) - $started) * 1000);

        Log::channel('ai')->info('rag_query', [
            'question' => mb_substr($question, 0, 300),
            'user_id' => $userId,
            'role' => $role,
            'provider' => $this->ai->name(),
            'model' => $this->ai->model(),
            'history_turns' => count($history),
            'retrieved' => $hits->map(fn ($h) => ['document_id' => $h['document']->id, 'page' => $h['chunk']->page_number, 'score' => round($h['score'], 3)])->values()->all(),
            'found' => $result['found'],
            'latency_ms' => $latency,
        ]);

        return $result + ['provider' => $this->ai->name(), 'latency_ms' => $latency];
    }


    /**
     * Retrieval hibrida. Publik untuk dipakai pencarian semantik & evaluasi.
     *
     * @return Collection<int, array{chunk:DocumentChunk,document:Document,score:float,lexical:float,vector:float,coverage:float}>
     */
    public function retrieve(string $query, string $role, ?int $limit = null): Collection
    {
        $query = trim($query);
        $terms = Text::keywords($query);

        if ($query === '' || ! $terms) {
            return collect();
        }

        $limit ??= (int) config('ai.rag.top_k', 5);

        $chunks = DocumentChunk::query()
            ->with(['document.category', 'embedding'])
            ->whereHas('document', fn ($q) => $q->visibleToRole($role))
            ->limit(3000)
            ->get();

        if ($chunks->isEmpty()) {
            return collect();
        }

        // --- statistik korpus untuk BM25/IDF ---
        $tokensByChunk = [];
        $docFreq = [];
        $totalLength = 0;

        foreach ($chunks as $i => $chunk) {
            $tokens = Text::tokens($chunk->content);
            $tokensByChunk[$i] = $tokens;
            $totalLength += count($tokens);
            foreach (array_unique($tokens) as $token) {
                $docFreq[$token] = ($docFreq[$token] ?? 0) + 1;
            }
        }

        $n = $chunks->count();
        $avgLength = max(1.0, $totalLength / $n);
        $idf = [];
        foreach ($terms as $term) {
            $df = $docFreq[$term] ?? 0;
            $idf[$term] = log(1 + ($n - $df + 0.5) / ($df + 0.5));
        }
        $idfTotal = max(0.0001, array_sum($idf));

        $years = array_values(array_filter($terms, fn ($t) => preg_match('/^(19|20)\d{2}$/', $t) === 1));
        $queryVector = $this->embeddings->embed($query);

        $k1 = 1.4;
        $b = 0.75;
        $scored = [];
        $maxBm25 = 0.0;

        foreach ($chunks as $i => $chunk) {
            $tokens = $tokensByChunk[$i];
            $tf = array_count_values($tokens);
            $length = max(1, count($tokens));

            $bm25 = 0.0;
            $matchedIdf = 0.0;

            foreach ($terms as $term) {
                if (! isset($tf[$term])) {
                    continue;
                }
                $freq = $tf[$term];
                $bm25 += $idf[$term] * (($freq * ($k1 + 1)) / ($freq + $k1 * (1 - $b + $b * $length / $avgLength)));
                $matchedIdf += $idf[$term];
            }

            // Tahun pada pertanyaan wajib cocok (isi chunk, tahun/periode dokumen).
            $yearOk = true;
            foreach ($years as $year) {
                $haystack = $chunk->content.' '.($chunk->document->year ?? '').' '.($chunk->document->period ?? '');
                if (! str_contains($haystack, $year)) {
                    $yearOk = false;
                }
            }

            $vector = $chunk->embedding?->vector ?: $this->embeddings->embed($chunk->content);
            $cosine = max(0.0, EmbeddingService::cosine($queryVector, $vector));

            $maxBm25 = max($maxBm25, $bm25);
            $scored[] = [
                'chunk' => $chunk,
                'document' => $chunk->document,
                'bm25' => $bm25,
                'coverage' => $matchedIdf / $idfTotal,
                'vector' => $cosine,
                'year_ok' => $yearOk,
            ];
        }

        $lexicalWeight = (float) config('ai.rag.lexical_weight', 0.65);
        $vectorWeight = (float) config('ai.rag.vector_weight', 0.35);
        $minScore = (float) config('ai.rag.min_score', 0.12);

        $hits = collect($scored)
            ->map(function (array $row) use ($maxBm25, $lexicalWeight, $vectorWeight) {
                $bm25Norm = $maxBm25 > 0 ? $row['bm25'] / $maxBm25 : 0.0;
                $row['lexical'] = round(0.6 * $bm25Norm + 0.4 * min(1.0, $row['coverage']), 4);
                $row['score'] = $lexicalWeight * $row['lexical'] + $vectorWeight * $row['vector'];

                return $row;
            })
            // Gerbang relevansi: cukup istilah penting yang cocok (berbobot IDF), atau
            // kemiripan semantik sangat tinggi; tahun harus cocok bila disebut.
            ->filter(fn ($row) => $row['year_ok']
                && ($row['coverage'] >= 0.5 || $row['vector'] >= 0.55)
                && $row['score'] >= $minScore)
            ->sortByDesc('score')
            ->values();

        // Maksimal 2 potongan per dokumen agar sumber beragam.
        $perDocument = [];
        $selected = $hits->filter(function ($row) use (&$perDocument) {
            $id = $row['document']->id;
            $perDocument[$id] = ($perDocument[$id] ?? 0) + 1;

            return $perDocument[$id] <= 2;
        })->take($limit)->values();

        return $selected->map(fn ($row) => [
            'chunk' => $row['chunk'],
            'document' => $row['document'],
            'score' => (float) $row['score'],
            'lexical' => (float) $row['lexical'],
            'vector' => (float) $row['vector'],
            'coverage' => (float) $row['coverage'],
        ]);
    }

    /** @return array<int, array<string, mixed>> satu sumber per dokumen (potongan terbaik). */
    private function sources(Collection $hits, string $role): array
    {
        return $hits->unique(fn ($h) => $h['document']->id)->take(4)->map(fn ($h) => [
            'title' => $h['document']->title,
            'url' => $this->sourceUrl($h['document'], $role),
            'document_id' => $h['document']->id,
            'excerpt' => Text::excerpt($h['chunk']->content, 220),
            'relevance_score' => round($h['score'], 4),
            'category' => $h['document']->category?->name,
            'year' => $this->yearOf($h['document']),
            'period' => $h['document']->period,
            'page' => $h['chunk']->page_number,
        ])->values()->all();
    }

    private function yearOf(Document $document): ?int
    {
        if ($document->year) {
            return (int) $document->year;
        }

        return preg_match('/\b((?:19|20)\d{2})\b/', (string) $document->period, $m) ? (int) $m[1] : null;
    }

    private function sourceUrl(Document $document, string $role): string
    {
        try {
            return $role === 'public'
                ? route('public.knowledge.show', $document->slug)
                : route('staff.knowledge.show', $document->id);
        } catch (\Throwable $e) {
            return '#';
        }
    }

    private function notFound(): array
    {
        return [
            'reply' => self::NOT_FOUND_MESSAGE,
            'sources' => [],
            'found' => false,
            'confidence' => null,
        ];
    }
}
