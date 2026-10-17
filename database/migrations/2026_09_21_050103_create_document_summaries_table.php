<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ringkasan dokumen otomatis (AI) maupun manual. Dipisah dari tabel
 * `documents` supaya riwayat ringkasan bisa dibuat ulang (regenerate)
 * tanpa menimpa data dokumen utama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->text('summary');
            $table->json('key_points')->nullable()->comment('Poin-poin penting hasil ekstraksi AI');
            $table->enum('generated_by', ['ai', 'manual'])->default('ai');
            $table->foreignId('generated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('model_used')->nullable()->comment('Mis. nama model AI yang dipakai');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_summaries');
    }
};
