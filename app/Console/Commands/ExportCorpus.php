<?php

namespace App\Console\Commands;

use App\Models\DocumentChunk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Mengekspor chunk dokumen PUBLIK ke JSON untuk evaluasi RAG di python/
 * (precision/recall/F1). Hanya dokumen publik agar korpus aman dibagikan.
 */
class ExportCorpus extends Command
{
    protected $signature = 'desa:export-corpus {--path=exports/corpus.json : Lokasi di storage/app/private}';

    protected $description = 'Ekspor chunk dokumen publik ke JSON untuk evaluasi RAG (python/rag_eval.py)';

    public function handle(): int
    {
        $rows = DocumentChunk::query()
            ->with('document.category')
            ->whereHas('document', fn ($q) => $q->visibleToRole('public'))
            ->orderBy('document_id')->orderBy('chunk_index')
            ->get()
            ->map(fn ($chunk) => [
                'id' => $chunk->id,
                'document_id' => $chunk->document_id,
                'title' => $chunk->document->title,
                'category' => $chunk->document->category?->name,
                'year' => $chunk->document->year,
                'page' => $chunk->page_number,
                'text' => $chunk->content,
            ])->values()->all();

        $path = (string) $this->option('path');
        Storage::disk('local')->put($path, json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $this->info(count($rows).' chunk diekspor ke '.Storage::disk('local')->path($path));

        return self::SUCCESS;
    }
}
