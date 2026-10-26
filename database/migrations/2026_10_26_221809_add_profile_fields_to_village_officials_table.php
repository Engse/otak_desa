<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom profil lengkap ke tabel village_officials.
 * - user_id : link ke akun staff yang mengelola baris ini (nullable, 1 staff = 1 official)
 * - title   : gelar akademik (S.H., S.Pd., dll.)
 * - period  : periode menjabat (mis. "2020–2026")
 * - vision  : visi jabatan
 * - mission : misi jabatan (text)
 * - phone   : kontak resmi kantor/langsung
 * - email_official : email dinas
 * - office_hours   : jam pelayanan (teks fleksibel, mis. "Senin–Jumat 08.00–16.00")
 * - bio     : narasi singkat tentang perangkat ini
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('village_officials', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->after('id');
            $table->string('title')->nullable()->after('name')->comment('Gelar akademik, mis. S.H., S.Pd.');
            $table->string('period')->nullable()->after('position')->comment('Periode menjabat, mis. 2020–2026');
            $table->string('phone')->nullable()->after('photo_path')->comment('Kontak resmi kantor desa');
            $table->string('email_official')->nullable()->after('phone')->comment('Email dinas/resmi');
            $table->string('office_hours')->nullable()->after('email_official')->comment('Jam pelayanan, mis. Senin-Jumat 08.00-16.00');
            $table->text('vision')->nullable()->after('office_hours')->comment('Visi jabatan');
            $table->text('mission')->nullable()->after('vision')->comment('Misi jabatan');
            $table->text('bio')->nullable()->after('mission')->comment('Narasi singkat tentang perangkat ini');
        });
    }

    public function down(): void
    {
        Schema::table('village_officials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['title', 'period', 'phone', 'email_official', 'office_hours', 'vision', 'mission', 'bio']);
        });
    }
};

