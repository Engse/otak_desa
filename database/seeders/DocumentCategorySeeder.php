<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'RPJMDes', 'slug' => 'rpjmdes', 'icon' => 'target', 'description' => 'Rencana Pembangunan Jangka Menengah Desa'],
            ['name' => 'RKPDes', 'slug' => 'rkpdes', 'icon' => 'calendar-clock', 'description' => 'Rencana Kerja Pemerintah Desa (tahunan)'],
            ['name' => 'APBDes', 'slug' => 'apbdes', 'icon' => 'wallet', 'description' => 'Anggaran Pendapatan dan Belanja Desa'],
            ['name' => 'Perdes', 'slug' => 'perdes', 'icon' => 'gavel', 'description' => 'Peraturan Desa'],
            ['name' => 'Perkades', 'slug' => 'perkades', 'icon' => 'scroll-text', 'description' => 'Peraturan Kepala Desa'],
            ['name' => 'SK Desa', 'slug' => 'sk-desa', 'icon' => 'stamp', 'description' => 'Surat Keputusan Kepala Desa'],
            ['name' => 'SOP', 'slug' => 'sop', 'icon' => 'list-checks', 'description' => 'Standar Operasional Prosedur pelayanan desa'],
            ['name' => 'Laporan', 'slug' => 'laporan', 'icon' => 'file-bar-chart', 'description' => 'Laporan pertanggungjawaban & kegiatan desa'],
            ['name' => 'Proposal', 'slug' => 'proposal', 'icon' => 'file-signature', 'description' => 'Proposal kegiatan/bantuan'],
            ['name' => 'Notulen', 'slug' => 'notulen', 'icon' => 'notebook-pen', 'description' => 'Notulen rapat & musyawarah'],
            ['name' => 'Dokumentasi Pembangunan', 'slug' => 'dokumentasi-pembangunan', 'icon' => 'hard-hat', 'description' => 'Dokumentasi progres pembangunan'],
            ['name' => 'Dokumen Administrasi', 'slug' => 'administrasi', 'icon' => 'folder-archive', 'description' => 'Surat-menyurat & dokumen administrasi'],
        ];

        foreach ($categories as $index => $category) {
            DocumentCategory::updateOrCreate(['slug' => $category['slug']], $category + ['order_number' => $index + 1]);
        }
    }
}
