<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Upgrade tabel `news` menjadi CMS berita: workflow status
 * (draft -> review -> published -> archived), kategori/tag relasional,
 * metadata SEO, waktu baca, galeri, dan penanda konten hasil AI.
 * Kolom lama (category enum, source_type, dst.) sengaja dipertahankan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->string('status', 20)->default('draft');
            $table->foreignId('category_id')->nullable()->constrained('news_categories')->nullOnDelete();
            $table->string('author_name')->nullable();
            $table->string('seo_title', 120)->nullable();
            $table->string('meta_description', 200)->nullable();
            $table->unsignedSmallInteger('read_time')->default(1);
            $table->string('image_alt')->nullable();
            $table->string('image_caption')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->json('gallery')->nullable();
            $table->boolean('ai_generated')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
        });

        // Berita lama yang sudah punya tanggal terbit dianggap sudah diterbitkan.
        DB::table('news')->whereNotNull('published_at')->update(['status' => 'published']);
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropIndex(['status', 'published_at']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('published_by');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'status', 'author_name', 'seo_title', 'meta_description', 'read_time',
                'image_alt', 'image_caption', 'thumbnail_path', 'gallery', 'ai_generated',
            ]);
        });
    }
};
