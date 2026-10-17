<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman informasi statis yang dikelola dari database (PPID, Zona Integritas,
 * Profil, Layanan, Inovasi, FAQ). Satu tabel + satu controller melayani
 * puluhan halaman menu sehingga tidak ada halaman kosong/broken link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->string('section', 40);
            $table->string('slug', 120);
            $table->string('title');
            $table->string('summary', 300)->nullable();
            $table->longText('body');
            $table->string('icon', 40)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['section', 'slug']);
            $table->index('section');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_pages');
    }
};
