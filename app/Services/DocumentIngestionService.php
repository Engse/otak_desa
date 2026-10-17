<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentEmbedding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pipeline: Dokumen -> ekstraksi teks (+OCR) -> pembersihan -> chunking ->
 * embedding -> penyimpanan. Dipanggil saat dokumen diunggah/diubah, oleh
 * seeder, dan oleh `php artisan desa:reindex`.
 */
class DocumentIngestionService
{
    public function __construct(
        private TextExtractor $extractor,
        private TextChunker $chunker,
        private EmbeddingService $embeddings,
    ) {
    }

    /** @return int jumlah chunk yang tersimpan */
    public function ingest(Document $document): int
    {
        $status = 'metadata_only';
        $pages = [];
        $disk = Storage::disk('local');

        if ($document->file_path && $disk->exists($document->file_path)) {
            $extension = (string) ($document->file_type ?: pathinfo($document->file_path, PATHINFO_EXTENSION));
            $result = $this->extractor->extract($disk->path($document->file_path), $extension);
            $status = $result['status'];
            $pages = $result['pages'];
        }

        $pages = array_values(array_filter($pages, fn ($p) => trim((string) $p['text']) !== ''));

        if (! $pages && in_array($status, ['extracted', 'ocr'], true)) {
            $status = 'metadata_only';
        }

        $document->loadMissing('category', 'summary');

        $chunks = [];
        $meta = $this->metadataText($document);
        if ($meta !== '') {
            $chunks[] = ['page' => null, 'text' => $meta];
        }
        foreach ($this->chunker->chunk($pages) as $chunk) {
            $chunks[] = $chunk;
        }

        DB::transaction(function () use ($document, $chunks) {
            $oldIds = $document->chunks()->pluck('id');
            DocumentEmbedding::whereIn('document_chunk_id', $oldIds)->delete();
            $document->chunks()->delete();

            foreach ($chunks as $index => $chunk) {
                $model = $document->chunks()->create([
                    'chunk_index' => $index,
                    'page_number' => $chunk['page'],
                    'content' => $chunk['text'],
                    'char_count' => mb_strlen($chunk['text']),
                ]);

                $model->embedding()->create([
                    'model' => $this->embeddings->modelName(),
                    'dimensions' => $this->embeddings->dimensions(),
                    'vector' => $this->embeddings->embed($chunk['text']),
                ]);
            }
        });

        $maxPage = collect($pages)->pluck('page')->filter()->max();

        $document->forceFill([
            'extraction_status' => $status,
            'page_count' => $maxPage ?: null,
            'indexed_at' => now(),
        ])->save();

        return count($chunks);
    }

    private function metadataText(Document $document): string
    {
        $parts = array_filter([
            'Judul: '.$document->title.'.',
            $document->category?->name ? 'Kategori: '.$document->category->name.'.' : null,
            $document->year ? 'Tahun: '.$document->year.'.' : null,
            $document->period ? 'Periode: '.$document->period.'.' : null,
            $document->description ? 'Deskripsi: '.$document->description : null,
            $document->summary?->summary ? 'Ringkasan: '.$document->summary->summary : null,
            ! empty($document->tags) ? 'Tag: '.implode(', ', (array) $document->tags).'.' : null,
        ]);

        return trim(implode(' ', $parts));
    }
}
