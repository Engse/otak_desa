<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VillageEvent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** 13 agenda dummy (tanggal relatif terhadap hari ini). Dua agenda bersifat internal. */
class EventSeeder extends Seeder
{
    public function run(): void
    {
        if (VillageEvent::exists()) {
            return;
        }

        $creator = User::where('email', 'administrasi@penambangan.test')->value('id') ?? User::value('id');

        $events = [
            [-45, '08:00', 'Peringatan Hari Kemerdekaan RI', 'Budaya', 'Lapangan Desa', true],
            [-20, '19:30', 'Musyawarah Desa Penyusunan RKPDes', 'Musyawarah', 'Balai Desa', true],
            [-8, '08:30', 'Posyandu Balita Dusun A', 'Posyandu', 'Balai Dusun A', true],
            [2, '09:00', 'Rapat Koordinasi Pemerintah Desa', 'Rapat', 'Kantor Desa', true],
            [4, '19:30', 'Musyawarah Dusun A', 'Musyawarah', 'Balai Dusun A', true],
            [5, '13:00', 'Rapat Evaluasi Pembangunan (Internal)', 'Rapat', 'Ruang Rapat Kantor Desa', false],
            [6, '08:30', 'Posyandu Balita Dusun B', 'Posyandu', 'Balai Dusun B', true],
            [9, '06:30', 'Gotong Royong RT 02 RW 01', 'Gotong Royong', 'Lingkungan RT 02 RW 01', true],
            [12, '09:00', 'Pelatihan UMKM Digital Angkatan 2', 'Pelatihan', 'Balai Desa', true],
            [14, '07:00', 'Senam Sehat Lansia', 'Kegiatan Desa', 'Lapangan Desa', true],
            [18, '09:00', 'Penyaluran Bantuan Sosial Tahap 4', 'Kegiatan Desa', 'Balai Desa', true],
            [21, '19:30', 'Rapat BPD dan Pemerintah Desa', 'Rapat', 'Kantor Desa', true],
            [25, '06:30', 'Kerja Bakti Sungai Mangetan Kanal', 'Gotong Royong', 'Bantaran Sungai Mangetan Kanal', true],
        ];

        foreach ($events as [$offset, $time, $title, $category, $location, $public]) {
            [$hour, $minute] = array_map('intval', explode(':', $time));
            $start = now()->addDays($offset)->setTime($hour, $minute);

            VillageEvent::create([
                'title' => $title,
                'slug' => Str::slug($title).'-'.$start->format('Ymd'),
                'description' => 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.',
                'location' => $location,
                'category' => $category,
                'start_at' => $start,
                'end_at' => $start->copy()->addHours(3),
                'is_public' => $public,
                'created_by' => $creator,
            ]);
        }
    }
}
