<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak akses arsip warga oleh petugas - bagian dari sistem hak akses
 * untuk menjaga privasi data warga (siapa membuka/mengunduh arsip apa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_archive_id')->constrained('resident_archives')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('action', ['view', 'download', 'print'])->default('view');
            $table->string('ip_address')->nullable();
            $table->timestamp('accessed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_access_logs');
    }
};
