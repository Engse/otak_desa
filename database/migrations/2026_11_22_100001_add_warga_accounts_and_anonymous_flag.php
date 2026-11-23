<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akun warga (role "warga" sudah ada di enum users.role sejak awal) + pengaduan anonim.
 *
 * users:
 *  - is_active      : akun bisa dinonaktifkan tanpa dihapus (sesi aktif langsung diakhiri).
 *  - last_login_*   : jejak login terakhir (warga & staff) untuk audit.
 *
 * complaints:
 *  - is_anonymous   : pelapor memilih anonim. Identitas (nama, NIK, kontak, EMAIL) tidak
 *                     ditampilkan ke petugas. Tautan user_id dipertahankan HANYA agar balasan
 *                     desa tetap sampai ke email pemilik akun dan tampil di akunnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('staff_role_id');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->index('role');
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->boolean('is_anonymous')->default(false)->after('tracking_code');
        });

        // Pengaduan lama yang dikirim sebagai "Anonim" ditandai anonim.
        DB::table('complaints')->where('reporter_name', 'Anonim')->update(['is_anonymous' => true]);
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn('is_anonymous');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['is_active', 'last_login_at', 'last_login_ip']);
        });
    }
};
