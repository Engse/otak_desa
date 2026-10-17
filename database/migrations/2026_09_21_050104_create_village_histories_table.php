<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat/sejarah pembangunan desa - linimasa yang tampil di halaman
 * profil desa maupun jadi konteks tambahan untuk AI Desa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_histories', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('year', 4);
            $table->string('period')->nullable()->comment('Mis. "2018-2020" bila berupa rentang');
            $table->text('description');
            $table->string('cover_image')->nullable();
            $table->enum('category', ['sejarah', 'pembangunan', 'prestasi'])->default('pembangunan');
            $table->unsignedInteger('order_number')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_histories');
    }
};
