<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: peran/izin/akun dulu, lalu referensi (kategori, jenis
     * surat, profil), baru data demo.
     *
     * Di lingkungan production data demo & akun demo TIDAK dibuat kecuali
     * SEED_DEMO_DATA=true (jangan pernah aktifkan di server publik).
     */
    public function run(): void
    {
        $this->call([
            StaffRoleSeeder::class,
            PermissionSeeder::class,
            DocumentCategorySeeder::class,
            NewsCategorySeeder::class,
            LetterTypeSeeder::class,
            VillageProfileSeeder::class,
        ]);

        if (app()->environment('production') && ! filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->command?->warn('Environment production: akun & data demo dilewati (set SEED_DEMO_DATA=true untuk memaksa).');

            return;
        }

        // VillageHistory.created_by wajib merujuk user, jadi setelah UserSeeder.
        $this->call([
            UserSeeder::class,
            WargaDemoSeeder::class,
            VillageHistorySeeder::class,
            VillageOfficialSeeder::class,
            NewsSeeder::class,
            DemoDataSeeder::class,
        ]);

        $this->call(SmartVillageSeeder::class);
    }
}
