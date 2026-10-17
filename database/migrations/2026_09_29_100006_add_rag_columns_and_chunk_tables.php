<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pipeline RAG: dokumen -> teks -> chunk -> embedding.
 * Vektor disimpan sebagai JSON supaya portabel di PostgreSQL/MySQL/SQLite.
 * Pengguna PostgreSQL dapat mengganti ke pgvector (lihat docs/AI_RAG.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->json('tags')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('extraction_status', 20)->default('pending')
                ->comment('pending | extracted | ocr | metadata_only | failed');
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->timestamp('indexed_at')->nullable();
        });

        Schema::create('document_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index');
            $table->unsignedInteger('page_number')->nullable();
            $table->text('content');
            $table->unsignedInteger('char_count')->default(0);
            $table->timestamps();

            $table->unique(['document_id', 'chunk_index']);
        });

        Schema::create('document_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_chunk_id')->unique()->constrained('document_chunks')->cascadeOnDelete();
            $table->string('model', 80);
            $table->unsignedSmallInteger('dimensions');
            $table->json('vector');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_embeddings');
        Schema::dropIfExists('document_chunks');

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['year']);
            $table->dropColumn(['year', 'tags', 'version', 'extraction_status', 'page_count', 'indexed_at']);
        });
    }
};
