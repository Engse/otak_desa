<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VillageOfficial;
use Illuminate\Database\Seeder;

/**
 * Seed data perangkat desa dan hubungkan ke akun user masing-masing.
 * - Kepala Desa: berdasarkan sumber publik resmi.
 * - Staff lainnya: dibuat berdasarkan akun user yang ada, agar setiap
 *   staff langsung bisa login dan mengisi profil mereka.
 */
class VillageOfficialSeeder extends Seeder
{
    public function run(): void
    {
        // Mapping: email akun → data profil awal
        $staffMap = [
            'kades@penambangan.test' => [
                'name'         => 'Helmy Firmansyah',
                'title'        => 'S.H.',
                'position'     => 'Kepala Desa',
                'period'       => '2020–2026',
                'order_number' => 1,
                'office_hours' => 'Senin–Jumat 08.00–16.00 WIB',
                'source_url'   => 'https://balongbendo.sidoarjokab.go.id/index-1.php',
                'source_type'  => 'berita_resmi',
                'scraped_at'   => now(),
            ],
            'sekdes@penambangan.test' => [
                'name'         => 'Budi Santoso',
                'position'     => 'Sekretaris Desa',
                'order_number' => 2,
                'office_hours' => 'Senin–Jumat 08.00–16.00 WIB',
            ],
            'admin@penambangan.test' => [
                'name'         => 'Admin Sistem Desa',
                'position'     => 'Admin Sistem',
                'order_number' => 3,
                'office_hours' => 'Senin–Jumat 08.00–16.00 WIB',
            ],
            'staff@penambangan.test' => [
                'name'         => 'Siti Aminah',
                'position'     => 'Staff Pelayanan',
                'order_number' => 4,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
            'administrasi@penambangan.test' => [
                'name'         => 'Andi Pratama',
                'position'     => 'Staff Administrasi',
                'order_number' => 5,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
            'pembangunan@penambangan.test' => [
                'name'         => 'Dewi Lestari',
                'position'     => 'Staff Pembangunan',
                'order_number' => 6,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
            'ppid@penambangan.test' => [
                'name'         => 'Rina Wulandari',
                'position'     => 'PPID (Pejabat Pengelola Informasi & Dokumentasi)',
                'order_number' => 7,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
            'berita@penambangan.test' => [
                'name'         => 'Operator Berita Desa',
                'position'     => 'Operator Berita & Publikasi',
                'order_number' => 8,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
            'database@penambangan.test' => [
                'name'         => 'Operator Database Desa',
                'position'     => 'Operator Sistem Informasi Desa',
                'order_number' => 9,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
            'keuangan@penambangan.test' => [
                'name'         => 'Staff Keuangan Desa',
                'position'     => 'Kaur Keuangan',
                'order_number' => 10,
                'office_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            ],
        ];

        foreach ($staffMap as $email => $data) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                continue;
            }

            VillageOfficial::updateOrCreate(
                ['user_id' => $user->id],
                array_merge($data, [
                    'is_active'   => true,
                    'source_type' => $data['source_type'] ?? 'user_input',
                ])
            );
        }
    }
}
