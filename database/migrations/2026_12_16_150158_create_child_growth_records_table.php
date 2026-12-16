<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_growth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete(); // ID warga anak
            $table->foreignId('posyandu_service_id')->nullable()->constrained('posyandu_services')->nullOnDelete();
            $table->date('checkup_date'); // Tanggal pengukuran
            $table->unsignedInteger('age_months'); // Usia anak (bulan)
            $table->decimal('weight_kg', 5, 2); // Berat badan (kg)
            $table->decimal('height_cm', 5, 2); // Tinggi / panjang badan (cm)
            $table->decimal('head_circumference_cm', 5, 2)->nullable(); // Lingkar kepala (cm)
            $table->decimal('upper_arm_circumference_cm', 5, 2)->nullable(); // Lingkar lengan atas (cm)
            $table->string('nutrition_status'); // Status: normal, risiko_stunting, stunting, gizi_kurang
            $table->string('immunization_given')->nullable(); // Imunisasi / vitamin yang diberikan
            $table->text('notes')->nullable(); // Catatan kader/bidan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_growth_records');
    }
};