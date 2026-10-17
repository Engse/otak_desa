<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use Illuminate\Database\Seeder;

class NewsCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Berita', 'berita', 'Kabar terbaru seputar desa'],
            ['Kegiatan', 'kegiatan', 'Dokumentasi kegiatan desa dan warga'],
            ['Pengumuman', 'pengumuman', 'Pengumuman resmi pemerintah desa'],
            ['Pembangunan', 'pembangunan', 'Pembangunan dan infrastruktur desa'],
            ['Pemerintahan', 'pemerintahan', 'Penyelenggaraan pemerintahan desa'],
            ['Sosial', 'sosial', 'Kegiatan sosial dan kesejahteraan warga'],
            ['Budaya', 'budaya', 'Seni, tradisi, dan budaya desa'],
            ['Ekonomi', 'ekonomi', 'UMKM, pasar, dan potensi ekonomi desa'],
            ['Artikel', 'artikel', 'Artikel dan informasi edukatif'],
        ];

        foreach ($categories as $index => [$name, $slug, $description]) {
            NewsCategory::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description, 'sort_order' => $index + 1]);
        }
    }
}
