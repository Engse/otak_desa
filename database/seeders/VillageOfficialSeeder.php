<?php

namespace Database\Seeders;

use App\Models\VillageOfficial;
use Illuminate\Database\Seeder;

/**
 * Struktur pemerintahan untuk halaman publik. Kepala Desa diisi nama
 * sungguhan hasil riset (bukan dummy) karena ini memang informasi publik
 * yang lazim tercantum di situs resmi pemerintah desa manapun - dicatat
 * sumber & tanggalnya supaya desa bisa memverifikasi/memperbarui.
 * Posisi perangkat lain SENGAJA tidak diisi nama (master prompt bagian B:
 * "jangan pernah menciptakan nama pejabat... tanpa sumber") - staff desa
 * yang punya data resmi bisa melengkapinya lewat panel nanti.
 */
class VillageOfficialSeeder extends Seeder
{
    public function run(): void
    {
        VillageOfficial::updateOrCreate(
            ['name' => 'Helmy Firmansyah, S.H.', 'position' => 'Kepala Desa'],
            [
                'order_number' => 1,
                'is_active' => true,
                'source_url' => 'https://balongbendo.sidoarjokab.go.id/index-1.php',
                'source_type' => 'berita_resmi',
                'scraped_at' => now(),
            ]
        );
    }
}
