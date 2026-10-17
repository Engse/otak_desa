<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\SakipReport;
use Illuminate\Database\Seeder;

/** Perjanjian & laporan kinerja 2019-2027 (angka DUMMY untuk contoh tampilan). */
class SakipSeeder extends Seeder
{
    public function run(): void
    {
        if (SakipReport::exists()) {
            return;
        }

        // [tahun, capaian %, skor, ringkasan]
        $years = [
            [2019, 82, 78.5, 'Fokus penataan administrasi dan jalan lingkungan.'],
            [2020, 76, 74.0, 'Kegiatan disesuaikan dengan pembatasan; anggaran dialihkan ke bantuan sosial.'],
            [2021, 85, 80.2, 'Pemulihan kegiatan dan digitalisasi awal layanan.'],
            [2022, 88, 83.6, 'Perbaikan drainase dan penguatan UMKM.'],
            [2023, 90, 85.1, 'Pengembangan wisata sungai dan pasar desa.'],
            [2024, 92, 87.4, 'Revitalisasi sarana balai dusun dan bantuan sosial.'],
            [2025, 94, 89.9, 'PJU terpasang, pelatihan UMKM, layanan surat online.'],
            [2026, 71, null, 'Tahun berjalan: pembangunan jalan Dusun A, drainase, dan pelatihan UMKM digital.'],
            [2027, null, null, 'Perencanaan: target ditetapkan setelah musyawarah desa.'],
        ];

        foreach ($years as [$year, $achievement, $score, $summary]) {
            $document = Document::public()->where('year', $year)->whereHas('category', fn ($q) => $q->where('slug', 'laporan'))->first();

            SakipReport::create([
                'year' => $year,
                'title' => "Perjanjian Kinerja Desa Penambangan {$year}",
                'doc_type' => 'perjanjian_kinerja',
                'target_value' => 100,
                'summary' => 'Target kinerja tahun '.$year.' (data demo).',
            ]);

            SakipReport::create([
                'year' => $year,
                'title' => "Laporan Kinerja Desa Penambangan {$year}",
                'doc_type' => 'laporan_kinerja',
                'target_value' => 100,
                'realized_value' => $achievement,
                'performance_score' => $score,
                'summary' => $summary.' (data demo)',
                'document_id' => $document?->id,
            ]);
        }
    }
}
