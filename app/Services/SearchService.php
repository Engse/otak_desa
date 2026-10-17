<?php

namespace App\Services;

use App\Models\Document;
use App\Models\LetterType;
use App\Models\News;
use App\Models\SitePage;
use App\Models\VillageProgram;
use App\Support\Text;
use Illuminate\Support\Collection;

/**
 * Pencarian global portal: Berita, Dokumen, Layanan, Informasi (halaman), Program.
 * Mode 'keyword' = pencarian biasa; mode 'ai' = pencarian semantik atas isi
 * dokumen publik (retrieval hibrida RAG). Hanya konten PUBLIK yang dicari.
 */
class SearchService
{
    public function __construct(private RagService $rag)
    {
    }

    /** @return array<string, Collection> */
    public function search(string $term, string $mode = 'keyword'): array
    {
        $term = trim($term);
        $result = [
            'news' => collect(), 'documents' => collect(), 'services' => collect(),
            'pages' => collect(), 'programs' => collect(),
        ];

        if (mb_strlen($term) < 2) {
            return $result;
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], mb_strtolower($term)).'%';

        $result['news'] = News::published()->villageOnly()->with('newsCategory')->search($term)->latest('published_at')->limit(8)->get();

        $result['documents'] = $mode === 'ai' ? $this->semanticDocuments($term) : $this->keywordDocuments($like);

        $result['services'] = LetterType::where('is_active', true)
            ->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like]))
            ->limit(6)->get();

        $result['pages'] = SitePage::published()
            ->where(fn ($q) => $q->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(summary) LIKE ?', [$like])->orWhereRaw('LOWER(body) LIKE ?', [$like]))
            ->limit(8)->get();

        $result['programs'] = VillageProgram::where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like]))
            ->limit(6)->get();

        return $result;
    }

    /** @return Collection<int, array{document:Document,score:?float,excerpt:string,page:?int}> */
    private function keywordDocuments(string $like): Collection
    {
        return Document::public()->with('category')
            ->where(fn ($q) => $q->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like]))
            ->latest('published_at')->limit(10)->get()
            ->map(fn (Document $d) => ['document' => $d, 'score' => null, 'excerpt' => Text::excerpt((string) $d->description, 170), 'page' => null]);
    }

    /** @return Collection<int, array{document:Document,score:?float,excerpt:string,page:?int}> */
    private function semanticDocuments(string $term): Collection
    {
        return $this->rag->retrieve($term, 'public', 10)
            ->unique(fn ($h) => $h['document']->id)
            ->map(fn ($h) => [
                'document' => $h['document'],
                'score' => round($h['score'], 3),
                'excerpt' => Text::excerpt($h['chunk']->content, 170),
                'page' => $h['chunk']->page_number,
            ])->values();
    }
}
