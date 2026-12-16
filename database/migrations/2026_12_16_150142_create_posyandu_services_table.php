<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posyandu_services', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // Nama kegiatan Posyandu
            $table->date('service_date'); // Tanggal pelaksanaan
            $table->string('location'); // Lokasi / Dusun / RT
            $table->string('service_type'); // Jenis: balita, ibu_hamil, lansia, umum
            $table->text('notes')->nullable(); // Catatan kegiatan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posyandu_services');
    }
};