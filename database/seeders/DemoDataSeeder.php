<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seluruh data DEMO (semua dummy). Urutan penting: penduduk & program lebih
 * dulu karena dipakai layanan/dokumen/berita.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ResidentSeeder::class,
            SitePageSeeder::class,
            DemoNewsSeeder::class,
            EventSeeder::class,
            ProgramBudgetSeeder::class,
            DocumentDemoSeeder::class,
            ServiceDemoSeeder::class,
            GalleryDemoSeeder::class,
            SakipSeeder::class,
            ArchiveDemoSeeder::class,
            LetterSeeder::class,
            AuditDemoSeeder::class,
        ]);
    }
}
