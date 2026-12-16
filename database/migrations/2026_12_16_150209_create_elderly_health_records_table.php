<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elderly_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete(); // ID warga lansia
            $table->foreignId('posyandu_service_id')->nullable()->constrained('posyandu_services')->nullOnDelete();
            $table->date('checkup_date'); // Tanggal pemeriksaan
            $table->string('blood_pressure')->nullable(); // Tekanan darah (misal: 130/80)
            $table->decimal('weight_kg', 5, 2)->nullable(); // Berat badan (kg)
            $table->decimal('blood_sugar', 6, 2)->nullable(); // Gula darah (mg/dL)
            $table->decimal('cholesterol', 6, 2)->nullable(); // Kolesterol (mg/dL)
            $table->decimal('uric_acid', 5, 2)->nullable(); // Asam urat (mg/dL)
            $table->text('complaints')->nullable(); // Keluhan kesehatan
            $table->text('notes')->nullable(); // Catatan tindak lanjut
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elderly_health_records');
    }
};