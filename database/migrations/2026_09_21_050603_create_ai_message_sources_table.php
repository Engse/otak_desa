<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel meta yang menghubungkan jawaban AI (ai_messages, role=assistant)
 * dengan dokumen sumber aslinya di modul Knowledge Desa - dipakai untuk
 * fitur "Menampilkan sumber dokumen dari setiap jawaban".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_message_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_message_id')->constrained('ai_messages')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->text('excerpt')->nullable()->comment('Cuplikan teks yang dijadikan rujukan');
            $table->decimal('relevance_score', 5, 4)->nullable();
            $table->unsignedInteger('page_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_message_sources');
    }
};
