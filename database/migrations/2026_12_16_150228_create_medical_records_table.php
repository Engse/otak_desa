<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete(); // ID warga/pasien
            $table->date('visit_date'); // Tanggal periksa
            $table->text('chief_complaint'); // Keluhan utama
            $table->string('vital_signs')->nullable(); // Tanda vital (tensi, suhu, nadi)
            $table->string('diagnosis'); // Diagnosis dasar
            $table->text('treatment')->nullable(); // Tindakan medis
            $table->text('prescription')->nullable(); // Resep / obat
            $table->string('examiner_name')->nullable(); // Nama petugas/bidan/dokter
            $table->text('notes')->nullable(); // Catatan tambahan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};