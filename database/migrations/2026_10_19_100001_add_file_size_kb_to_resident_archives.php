<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom file_size_kb ke tabel resident_archives untuk keperluan
 * audit dan display ukuran file di UI arsip.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resident_archives', function (Blueprint $table) {
            $table->unsignedInteger('file_size_kb')->nullable()->after('file_type')
                ->comment('Ukuran file dalam kilobyte');
        });
    }

    public function down(): void
    {
        Schema::table('resident_archives', function (Blueprint $table) {
            $table->dropColumn('file_size_kb');
        });
    }
};
