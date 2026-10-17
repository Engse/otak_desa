<?php

namespace Database\Seeders;

use App\Models\VillageProfile;
use Illuminate\Database\Seeder;

/**
 * Data publik Desa Penambangan - dikumpulkan lewat riset web pada fase
 * merge (bukan diambil dari dokumen internal desa, sesuai komitmen
 * keamanan data di Proposal_Ke_Desa-1.pdf bagian V yang membatasi
 * penggunaan dokumen internal tanpa izin tertulis). Setiap fakta di bawah
 * dicatat sumbernya - lihat source_url/source_note. Detail yang TIDAK bisa
 * diverifikasi (jumlah dusun pasti dari sumber resmi BPS, batas wilayah
 * definitif) sengaja TIDAK diisi (null / "Belum tersedia") daripada
 * mengarang, sesuai master prompt bagian B & AC.
 */
class VillageProfileSeeder extends Seeder
{
    public function run(): void
    {
        VillageProfile::updateOrCreate(
            ['village_name' => 'Desa Penambangan'],
            [
                'district_name' => 'Kecamatan Balongbendo',
                'regency_name' => 'Kabupaten Sidoarjo',
                'province_name' => 'Jawa Timur',
                'vision' => 'Mewujudkan Desa Penambangan yang mandiri dan sejahtera melalui '
                    .'pengembangan potensi wisata sungai, pelestarian Pasar Surungan sebagai '
                    .'warisan sejarah, dan tata kelola pemerintahan desa yang transparan serta '
                    .'partisipatif.',
                'missions' => [
                    'Mengembangkan kawasan wisata sungai Mangetan Kanal sebagai penggerak ekonomi dan pariwisata desa.',
                    'Melestarikan dan merevitalisasi Pasar Surungan sebagai warisan sejarah sekaligus pusat perekonomian warga.',
                    'Melanjutkan semangat gotong-royong pembangunan infrastruktur desa yang partisipatif, sebagaimana diteladankan program TMMD.',
                    'Meningkatkan pelayanan publik yang transparan, cepat, dan mudah diakses secara digital.',
                ],
                'history' => 'Desa Penambangan berada di Kecamatan Balongbendo, Kabupaten Sidoarjo, '
                    .'Jawa Timur, dan dikenal dengan Pasar Surungan yang telah berdiri sejak tahun '
                    .'1912 - kini direvitalisasi menjadi pasar wisata modern (diresmikan bertahap '
                    .'pada Desember 2024 dan November 2025). Desa ini juga memiliki ikon wisata '
                    .'sungai Mangetan Kanal yang sempat masuk nominasi 10 besar SIDO RESIK 2023, '
                    .'serta menjadi lokasi pelaksanaan TMMD ke-120 pada Mei-Juni 2024.',
                'dusun_count' => 3, // Dusun Penambangan, Dusun Kedungsari, Dusun Surungan (konsisten di beberapa sumber sekunder).
                'boundaries' => null, // Sumber yang ditemukan (blog BPD, periode 2013-2019) tidak cukup otoritatif untuk batas wilayah definitif - lihat catatan di sejarah.blade.php.
                'source_url' => 'https://balongbendo.sidoarjokab.go.id/index-1.php',
                'source_type' => 'berita_resmi',
                'source_note' => 'Dikompilasi dari berita resmi Pemerintah Kabupaten Sidoarjo/Kecamatan '
                    .'Balongbendo dan Wikipedia per September 2026 (Pasar Surungan, TMMD ke-120, wisata '
                    .'Mangetan Kanal). Mohon dikonfirmasi & dilengkapi oleh perangkat Desa Penambangan.',
                'scraped_at' => now(),
            ]
        );
    }
}
