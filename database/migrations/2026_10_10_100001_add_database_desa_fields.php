<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Database Desa.
 *
 * - demo_id        : pengenal DEMO eksplisit (DEMO-PEND-0001 / DEMO-KK-0001) yang dipakai di
 *                    tabel & URL pencarian, sehingga NIK / No. KK tidak perlu tampil di daftar umum.
 * - data_status    : alur verifikasi data (verified | needs_verification), TERPISAH dari
 *                    "kelengkapan" yang dihitung langsung dari isian field.
 * - archived_at    : penduduk yang diarsipkan (is_active=false) tetap tersimpan, tidak ikut statistik.
 *
 * Riwayat perubahan memakai tabel audit_logs yang sudah ada (tidak membuat tabel duplikat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->string('demo_id', 20)->nullable()->unique()->after('id');
            $table->string('data_status', 20)->default('needs_verification')->after('is_active');
            $table->timestamp('verified_at')->nullable()->after('data_status');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->after('verified_by');
            $table->string('archive_reason', 255)->nullable()->after('archived_at');

            $table->index('data_status');
            $table->index('name');
            $table->index('birth_date');
            $table->index('dusun');
        });

        Schema::table('families', function (Blueprint $table) {
            $table->string('demo_id', 20)->nullable()->unique()->after('id');
            $table->index('head_name');
            $table->index('dusun');
        });

        // Backfill untuk database yang sudah berisi data (migrate tanpa --fresh).
        // pluck() dulu (bukan chunk/each): mengubah kolom yang dipakai di WHERE saat chunking
        // membuat baris terlewat.
        foreach (DB::table('residents')->whereNull('demo_id')->orderBy('id')->pluck('id') as $id) {
            DB::table('residents')->where('id', $id)->update(['demo_id' => sprintf('DEMO-PEND-%04d', $id)]);
        }
        foreach (DB::table('families')->whereNull('demo_id')->orderBy('id')->pluck('id') as $id) {
            DB::table('families')->where('id', $id)->update(['demo_id' => sprintf('DEMO-KK-%04d', $id)]);
        }
    }

    public function down(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->dropIndex(['head_name']);
            $table->dropIndex(['dusun']);
            $table->dropUnique(['demo_id']);
            $table->dropColumn('demo_id');
        });

        Schema::table('residents', function (Blueprint $table) {
            $table->dropIndex(['data_status']);
            $table->dropIndex(['name']);
            $table->dropIndex(['birth_date']);
            $table->dropIndex(['dusun']);
            $table->dropUnique(['demo_id']);
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['demo_id', 'data_status', 'verified_at', 'archived_at', 'archive_reason']);
        });
    }
};
