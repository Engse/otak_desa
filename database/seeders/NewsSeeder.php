<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Berita hasil riset web pada fase merge (bukan dokumen internal desa).
 * source_url HANYA diisi untuk halaman yang benar-benar saya buka
 * langsung (balongbendo.sidoarjokab.go.id/index-1.php) - untuk fakta yang
 * saya temukan lewat cuplikan hasil pencarian tanpa membuka artikel
 * aslinya, source_url sengaja dibiarkan null daripada menebak/mengarang
 * URL spesifik yang belum tentu benar (lihat master prompt bagian AC:
 * jangan mengklaim sumber yang tidak pasti).
 */
class NewsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'title' => 'Pasar Surungan Direvitalisasi Jadi Pasar Wisata Modern',
                'excerpt' => 'Pasar Surungan yang telah berdiri sejak 1912 kini direvitalisasi menjadi pasar wisata modern dengan sekitar 250 lapak, diresmikan bertahap sejak Desember 2024.',
                'content' => 'Pasar Surungan di Desa Penambangan, yang telah berdiri sejak tahun 1912, '
                    .'direvitalisasi menjadi pasar wisata modern. Peresmian dilakukan bertahap - '
                    .'tahap awal pada akhir Desember 2024, dan peresmian Pasar Wisata dengan sekitar '
                    .'250 lapak pada akhir November 2025. Revitalisasi ini menjadikan Pasar Surungan '
                    .'sebagai salah satu ikon perekonomian sekaligus wisata sejarah Desa Penambangan.',
                'category' => 'Potensi Desa',
                'published_at' => '2025-11-29',
                'source_type' => 'kabupaten',
                'source_url' => null,
            ],
            [
                'title' => 'TMMD ke-120 Digelar di Desa Penambangan',
                'excerpt' => 'Program TNI Manunggal Membangun Desa (TMMD) ke-120 Tahun Anggaran 2024 dilaksanakan di Desa Penambangan pada 8 Mei - 6 Juni 2024.',
                'content' => 'Desa Penambangan menjadi lokasi pelaksanaan TNI Manunggal Membangun Desa '
                    .'(TMMD) ke-120 Tahun Anggaran 2024, berlangsung sejak 8 Mei hingga 6 Juni 2024. '
                    .'Program ini merupakan bentuk sinergi TNI dan masyarakat dalam mempercepat '
                    .'pembangunan infrastruktur desa secara gotong-royong.',
                'category' => 'Pembangunan',
                'published_at' => '2024-06-06',
                'source_type' => 'kabupaten',
                'source_url' => null,
            ],
            [
                'title' => 'Wisata Sungai Mangetan Kanal Masuk Nominasi SIDO RESIK 2023',
                'excerpt' => 'Kawasan wisata sungai Mangetan Kanal di Desa Penambangan sempat masuk nominasi 10 besar ajang SIDO RESIK 2023.',
                'content' => 'Kawasan wisata sungai Mangetan Kanal yang dikelola warga Desa Penambangan '
                    .'sempat masuk nominasi 10 besar dalam ajang SIDO RESIK 2023, sebuah program '
                    .'penilaian kebersihan dan pengelolaan lingkungan berbasis sungai di Kabupaten '
                    .'Sidoarjo. Kepala Desa Penambangan saat itu turut mendorong pengembangan potensi '
                    .'wisata ini sebagai penggerak ekonomi warga.',
                'category' => 'Potensi Desa',
                'published_at' => '2023-11-15',
                'source_type' => 'kabupaten',
                'source_url' => null,
            ],
        ];

        foreach ($items as $item) {
            News::updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                array_merge($item, [
                    'slug' => Str::slug($item['title']),
                    'content' => '<p>'.e($item['content']).'</p>',
                    'status' => 'published',
                    'category_id' => \App\Models\NewsCategory::where('slug', match ($item['category']) {
                        'Potensi Desa' => 'ekonomi',
                        'Pembangunan' => 'pembangunan',
                        default => 'berita',
                    })->value('id'),
                    'read_time' => 1,
                    'village_relevance' => true,
                    'scraped_at' => now(),
                    'views_count' => 0,
                ])
            );
        }
    }
}
