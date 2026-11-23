<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * AKUN WARGA DEMO/PENGEMBANGAN SAJA (password: "password"). Email sudah terverifikasi supaya alur
 * "balasan desa -> email" bisa dicoba langsung. Hanya dijalankan lewat DatabaseSeeder pada blok demo
 * (dilewati di production kecuali SEED_DEMO_DATA=true). Wajib dihapus sebelum dipakai resmi.
 */
class WargaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'demo.warga@penambangan.test']);

        $user->forceFill([
            'name' => 'Warga Demo',
            'phone_number' => '081234500000',
            'password' => 'password',
            'role' => User::ROLE_WARGA,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();
    }
}
