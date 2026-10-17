<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Services\DocumentIngestionService;
use Illuminate\Console\Command;

class ReindexDocuments extends Command
{
    protected $signature = 'desa:reindex {--document= : ID dokumen tertentu (kosong = semua)}';

    protected $description = 'Bangun ulang indeks RAG (ekstraksi teks, chunk, embedding) untuk dokumen Knowledge Desa';

    public function handle(DocumentIngestionService $ingestion): int
    {
        $query = Document::query()->when($this->option('document'), fn ($q, $id) => $q->whereKey($id));
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->warn('Tidak ada dokumen untuk diindeks.');

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($total);
        $chunks = 0;
        $failed = 0;

        $query->chunkById(25, function ($documents) use ($ingestion, $bar, &$chunks, &$failed) {
            foreach ($documents as $document) {
                try {
                    $chunks += $ingestion->ingest($document);
                } catch (\Throwable $e) {
                    $failed++;
                    $this->newLine();
                    $this->error("Gagal mengindeks dokumen #{$document->id}: ".$e->getMessage());
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai: {$total} dokumen, {$chunks} chunk, {$failed} gagal.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
