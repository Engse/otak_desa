<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaduan: NIK pelapor (opsional) dan kode cek acak. Nomor pengaduan
 * berurutan (ADU-2026-0001) mudah ditebak, jadi status hanya dapat dilihat
 * dengan nomor + kode cek yang hanya diberikan kepada pelapor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('reporter_nik', 16)->nullable();
            $table->string('tracking_code', 12)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn(['reporter_nik', 'tracking_code']);
        });
    }
};
