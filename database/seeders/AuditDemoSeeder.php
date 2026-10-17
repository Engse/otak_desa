<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Contoh riwayat audit agar halaman Audit Log tidak kosong saat demo. */
class AuditDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (AuditLog::exists()) {
            return;
        }

        $kades = User::where('email', 'kades@penambangan.test')->first();
        $staff = User::where('email', 'staff@penambangan.test')->first();
        $berita = User::where('email', 'berita@penambangan.test')->first();

        $rows = [
            [$kades, 'login', 'auth', 'Login berhasil', 300],
            [$berita, 'login', 'auth', 'Login berhasil', 280],
            [$berita, 'create', 'berita', 'Berita: Bazar UMKM Akhir Pekan di Balai Desa', 270],
            [$berita, 'ai_query', 'berita', 'Draft berita AI: Bazar UMKM', 268],
            [$kades, 'publish', 'berita', 'Berita: Pengumuman Jadwal Pelayanan Akhir Tahun', 200],
            [$staff, 'view_sensitive', 'pelayanan', 'Lihat permohonan SRT-'.now()->year.'-0003 (memuat NIK pemohon)', 150],
            [$staff, 'update', 'pelayanan', 'Status SRT-'.now()->year.'-0012 menjadi needs_revision', 140],
            [$kades, 'download', 'dokumen', 'Unduh: apbdes-2026.txt', 90],
            [$kades, 'ai_query', 'ai-desa', 'Berapa anggaran pembangunan jalan?', 60],
            [$staff, 'update', 'pengaduan', 'Tanggapan untuk ADU-'.now()->year.'-0001', 30],
        ];

        foreach ($rows as [$user, $action, $module, $description, $minutesAgo]) {
            (new AuditLog)->forceFill([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder (data demo)',
                'created_at' => now()->subMinutes($minutesAgo * 6),
            ])->save();
        }
    }
}
