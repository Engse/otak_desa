<?php

namespace Database\Seeders;

use App\Models\StaffRole;
use Illuminate\Database\Seeder;

/** Jabatan perangkat desa (struktur umum Permendagri) + peran operasional sistem. */
class StaffRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Kepala Desa', 'slug' => 'kepala-desa'],
            ['name' => 'Sekretaris Desa', 'slug' => 'sekretaris-desa'],
            ['name' => 'Admin Sistem', 'slug' => 'admin'],
            ['name' => 'Staff Keuangan (Kaur Keuangan)', 'slug' => 'kaur-keuangan'],
            ['name' => 'Kaur Umum & Perencanaan', 'slug' => 'kaur-umum-perencanaan'],
            ['name' => 'Kasi Pemerintahan', 'slug' => 'kasi-pemerintahan'],
            ['name' => 'Kasi Kesejahteraan & Pelayanan', 'slug' => 'kasi-kesra-pelayanan'],
            ['name' => 'Operator Database (SID)', 'slug' => 'operator-sid'],
            ['name' => 'Staff Pelayanan', 'slug' => 'staff-pelayanan'],
            ['name' => 'Staff Administrasi', 'slug' => 'staff-administrasi'],
            ['name' => 'Staff Pembangunan', 'slug' => 'staff-pembangunan'],
            ['name' => 'PPID', 'slug' => 'ppid'],
            ['name' => 'Operator Berita', 'slug' => 'operator-berita'],
        ];

        foreach ($roles as $role) {
            StaffRole::updateOrCreate(['slug' => $role['slug']], $role + ['is_active' => true]);
        }
    }
}
