<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kalender kegiatan: catat siapa yang TERAKHIR mengubah jadwal (created_by tetap pembuat awal).
 * Riwayat lengkap perubahan (nilai lama -> baru) ada di audit_logs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_events', function (Blueprint $table) {
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('village_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};
