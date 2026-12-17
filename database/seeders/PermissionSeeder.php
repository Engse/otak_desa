<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\StaffRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'Melihat dashboard', 'slug' => 'dashboard.view', 'module' => 'dashboard'],
            ['name' => 'Membuat berita', 'slug' => 'news.create', 'module' => 'berita'],
            ['name' => 'Mengedit berita', 'slug' => 'news.edit', 'module' => 'berita'],
            ['name' => 'Mereview berita', 'slug' => 'news.review', 'module' => 'berita'],
            ['name' => 'Menerbitkan berita', 'slug' => 'news.publish', 'module' => 'berita'],
            ['name' => 'Menghapus berita', 'slug' => 'news.delete', 'module' => 'berita'],
            ['name' => 'Mengunggah dokumen', 'slug' => 'document.upload', 'module' => 'dokumen'],
            ['name' => 'Melihat dokumen', 'slug' => 'document.view', 'module' => 'dokumen'],
            ['name' => 'Menghapus dokumen', 'slug' => 'document.delete', 'module' => 'dokumen'],
            ['name' => 'Melihat arsip & data penduduk', 'slug' => 'resident.view', 'module' => 'penduduk'],
            ['name' => 'Mengubah data penduduk & keluarga', 'slug' => 'resident.edit', 'module' => 'penduduk'],
            ['name' => 'Menambah penduduk & keluarga', 'slug' => 'resident.create', 'module' => 'penduduk'],
            ['name' => 'Mengarsipkan data penduduk', 'slug' => 'resident.delete', 'module' => 'penduduk'],
            ['name' => 'Mengekspor data penduduk', 'slug' => 'resident.export', 'module' => 'penduduk'],
            ['name' => 'Mengimpor data penduduk', 'slug' => 'resident.import', 'module' => 'penduduk'],
            ['name' => 'Melihat NIK & No. KK lengkap', 'slug' => 'resident.sensitive', 'module' => 'penduduk'],
            ['name' => 'Melihat surat masuk & keluar', 'slug' => 'mail.view', 'module' => 'sekretariat'],
            ['name' => 'Mengelola surat masuk & keluar', 'slug' => 'mail.manage', 'module' => 'sekretariat'],
            ['name' => 'Menyetujui surat keluar', 'slug' => 'mail.approve', 'module' => 'sekretariat'],
            ['name' => 'Mengelola pelayanan', 'slug' => 'service.manage', 'module' => 'pelayanan'],
            ['name' => 'Mengelola pengaduan', 'slug' => 'complaint.manage', 'module' => 'pengaduan'],
            ['name' => 'Mengelola monitoring & anggaran', 'slug' => 'monitoring.manage', 'module' => 'monitoring'],
            ['name' => 'Menggunakan AI Desa', 'slug' => 'ai.use', 'module' => 'ai'],
            ['name' => 'Melihat laporan & analitik', 'slug' => 'reports.view', 'module' => 'laporan'],
            ['name' => 'Melihat audit log', 'slug' => 'audit.view', 'module' => 'sistem'],
            ['name' => 'Mengelola pengguna', 'slug' => 'users.manage', 'module' => 'sistem'],
            ['name' => 'Melihat role & izin', 'slug' => 'roles.manage', 'module' => 'sistem'],
            ['name' => 'Melihat data pertanian & prediksi panen', 'slug' => 'agriculture.view', 'module' => 'pertanian'],
            ['name' => 'Mengelola lahan, poktan & log pertanian', 'slug' => 'agriculture.manage', 'module' => 'pertanian'],
            ['name' => 'Mengelola harga komoditas desa', 'slug' => 'commodity.manage', 'module' => 'komoditas'],
            ['name' => 'Melihat bank sampah & laporan lingkungan', 'slug' => 'environment.view', 'module' => 'lingkungan'],
            ['name' => 'Mengelola bank sampah, jadwal & laporan lingkungan', 'slug' => 'environment.manage', 'module' => 'lingkungan'],
        ];

        $nextId = (int) Permission::max('id') + 1;

        foreach ($permissions as $permission) {
            $existing = Permission::where('slug', $permission['slug'])->first();

            if ($existing) {
                $existing->update([
                    'name'   => $permission['name'],
                    'module' => $permission['module'],
                ]);
            } else {
                DB::table('permissions')->insert([
                    'id'         => $nextId++,
                    'name'       => $permission['name'],
                    'slug'       => $permission['slug'],
                    'module'     => $permission['module'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Bersihkan izin lama versi sebelumnya yang tidak dipakai lagi.
        $obsolete = Permission::whereNotIn('slug', array_column($permissions, 'slug'))->pluck('id');
        if ($obsolete->isNotEmpty()) {
            DB::table('permission_staff_role')->whereIn('permission_id', $obsolete)->delete();
            Permission::whereIn('id', $obsolete)->delete();
        }

        $all = array_column($permissions, 'slug');
        $except = fn (array $remove) => array_values(array_diff($all, $remove));

        $map = [
            'kepala-desa' => $all,
            'admin' => $except(['news.publish', 'resident.sensitive', 'mail.approve']),
            'sekretaris-desa' => $except(['news.publish', 'news.delete', 'users.manage', 'roles.manage']),
            'kaur-keuangan' => ['dashboard.view', 'document.view', 'monitoring.manage', 'reports.view', 'ai.use'],
            'kaur-umum-perencanaan' => ['dashboard.view', 'document.upload', 'document.view', 'monitoring.manage', 'reports.view', 'ai.use', 'news.review', 'mail.view', 'mail.manage', 'agriculture.view', 'commodity.manage', 'environment.view'],
            'kasi-pemerintahan' => ['dashboard.view', 'document.view', 'resident.view', 'resident.edit', 'resident.create', 'resident.export', 'resident.sensitive', 'service.manage', 'ai.use', 'mail.view'],
            'kasi-kesra-pelayanan' => ['dashboard.view', 'service.manage', 'complaint.manage', 'resident.view', 'resident.edit', 'document.view', 'ai.use', 'mail.view', 'environment.view', 'environment.manage'],
            'operator-sid' => ['dashboard.view', 'document.upload', 'document.view', 'reports.view', 'ai.use', 'resident.view', 'resident.edit', 'resident.create', 'resident.export', 'resident.import', 'resident.sensitive'],
            'staff-pelayanan' => ['dashboard.view', 'service.manage', 'complaint.manage', 'document.view', 'resident.view', 'ai.use', 'commodity.manage', 'environment.view', 'environment.manage'],
            'staff-administrasi' => ['dashboard.view', 'document.upload', 'document.view', 'resident.view', 'resident.edit', 'resident.create', 'reports.view', 'ai.use', 'news.review', 'mail.view', 'mail.manage'],
            'staff-pembangunan' => ['dashboard.view', 'monitoring.manage', 'document.upload', 'document.view', 'reports.view', 'ai.use', 'agriculture.view', 'agriculture.manage', 'commodity.manage', 'environment.view', 'environment.manage'],
            'ppid' => ['dashboard.view', 'document.upload', 'document.view', 'document.delete', 'complaint.manage', 'reports.view', 'ai.use'],
            'operator-berita' => ['dashboard.view', 'news.create', 'news.edit', 'ai.use'],
        ];

        foreach ($map as $roleSlug => $slugs) {
            if ($role = StaffRole::where('slug', $roleSlug)->first()) {
                $role->permissions()->sync(Permission::whereIn('slug', $slugs)->pluck('id'));
            }
        }
    }
}