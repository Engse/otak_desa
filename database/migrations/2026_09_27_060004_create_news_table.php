<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Berita & Data Website Resmi (master prompt bagian O). Menyimpan
 * berita/pengumuman/agenda baik hasil kompilasi dari website resmi
 * Kecamatan Balongbendo/Kabupaten Sidoarjo (source_type=kecamatan/kabupaten)
 * maupun berita internal desa sendiri (source_type=internal). Kolom
 * village_relevance membedakan berita yang murni level kecamatan vs yang
 * relevan langsung untuk Desa Penambangan, sesuai pemisahan yang diminta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('content')->nullable();
            $table->enum('category', [
                'Berita Desa', 'Pemerintahan', 'Kegiatan', 'Pengumuman',
                'Pelayanan', 'Pembangunan', 'Potensi Desa', 'Lainnya',
            ])->default('Lainnya');
            $table->string('image_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->enum('source_type', ['internal', 'kecamatan', 'kabupaten', 'dummy'])->default('internal');
            $table->string('source_url')->nullable();
            $table->boolean('village_relevance')->default(true)
                ->comment('true = relevan langsung untuk Desa Penambangan, false = info umum kecamatan/kabupaten');
            $table->timestamp('scraped_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};
