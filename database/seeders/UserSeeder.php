<?php

namespace Database\Seeders;

use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * AKUN DEMO/PENGEMBANGAN SAJA (password: "password"; PIN 4 digit).
 * Wajib dihapus/diganti sebelum dipakai produksi. Nama-nama adalah data dummy.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['kades@penambangan.test', 'Kepala Desa Penambangan', 'kades', 'kepala-desa', '8888'],
            ['sekdes@penambangan.test', 'Budi Santoso', 'staff', 'sekretaris-desa', '1234'],
            ['admin@penambangan.test', 'Admin Sistem Desa', 'staff', 'admin', '1234'],
            ['staff@penambangan.test', 'Siti Aminah', 'staff', 'staff-pelayanan', '1234'],
            ['administrasi@penambangan.test', 'Andi Pratama', 'staff', 'staff-administrasi', '1234'],
            ['pembangunan@penambangan.test', 'Dewi Lestari', 'staff', 'staff-pembangunan', '1234'],
            ['ppid@penambangan.test', 'Rina Wulandari', 'staff', 'ppid', '1234'],
            ['berita@penambangan.test', 'Operator Berita Desa', 'staff', 'operator-berita', '1234'],
            ['database@penambangan.test', 'Operator Database Desa', 'staff', 'operator-sid', '1234'],
            ['keuangan@penambangan.test', 'Staff Keuangan Desa', 'staff', 'kaur-keuangan', '1234'],
        ];

        foreach ($accounts as [$email, $name, $role, $staffRole, $pin]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role' => $role,
                    'pin' => $pin,
                    'staff_role_id' => StaffRole::where('slug', $staffRole)->value('id'),
                ]
            );
        }
    }
}
