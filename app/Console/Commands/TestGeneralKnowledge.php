<?php

namespace App\Console\Commands;

use App\Services\GeneralKnowledgeService;
use Illuminate\Console\Command;

class TestGeneralKnowledge extends Command
{
    protected $signature = 'test:general-ai';
    protected $description = 'Test GeneralKnowledgeService responses';

    public function handle(GeneralKnowledgeService $service): void
    {
        $tests = [
            'bagaimana membuat laporan?',
            'cara pengaduan ke desa',
            'apa itu desa penambangan',
            'siapa kepala desa',
            'apa saja layanan yang tersedia',
            'ada berita terkini?',
            'kontak kantor desa',
            'jam buka kantor desa',
            'program pembangunan apa saja',
            'cara pakai website ini',
            'fitur apa saja yang ada di portal',
            'kegiatan desa mendatang',
        ];

        foreach ($tests as $q) {
            $result = $service->answer($q);
            if ($result) {
                $this->line("<fg=green>✅ FOUND</> Q: {$q}");
                $this->line('   → '.mb_substr($result['reply'], 0, 90).'...');
            } else {
                $this->line("<fg=red>❌ NULL</> Q: {$q}");
            }
            $this->newLine();
        }
    }
}
