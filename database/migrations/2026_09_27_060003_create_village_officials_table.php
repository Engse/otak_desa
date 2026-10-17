<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur pemerintahan/perangkat desa untuk halaman profil publik.
 * Terpisah dari tabel `users` karena tidak semua perangkat yang tampil
 * di struktur organisasi tentu punya akun login sistem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_officials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('position');
            $table->string('photo_path')->nullable();
            $table->unsignedInteger('order_number')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('source_url')->nullable();
            $table->string('source_type')->nullable()->comment('mis. berita_resmi, dummy_demo');
            $table->timestamp('scraped_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_officials');
    }
};
