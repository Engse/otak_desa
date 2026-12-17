<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmer_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('leader_name');
            $table->string('dusun', 100);
            $table->unsignedInteger('member_count')->default(0);
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('agricultural_lands', function (Blueprint $table) {
            $table->id();
            $table->string('land_code', 30)->unique();
            $table->foreignId('farmer_group_id')->nullable()->constrained('farmer_groups')->nullOnDelete();
            $table->string('owner_name');
            $table->string('dusun', 100);
            $table->decimal('area_hectares', 8, 2);
            $table->string('commodity_name', 100);
            $table->string('seed_variety', 100)->nullable();
            $table->date('planting_date');
            $table->date('estimated_harvest_date');
            $table->string('plant_status', 40)->default('sehat'); // sehat, perlu_perhatian, terserang_hama, siap_panen, panen_selesai
            $table->string('irrigation_type', 60)->default('Irigasi Teknis');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('agricultural_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agricultural_land_id')->constrained('agricultural_lands')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('activity_type', 40); // pemupukan, penyiraman, pengendalian_hama, penyiangan, lainnya
            $table->date('activity_date');
            $table->string('material_used')->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('harvest_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agricultural_land_id')->nullable()->constrained('agricultural_lands')->nullOnDelete();
            $table->string('commodity_name', 100);
            $table->string('seed_variety', 100)->nullable();
            $table->date('harvest_date');
            $table->decimal('area_hectares', 8, 2);
            $table->decimal('yield_ton', 10, 2);
            $table->decimal('productivity_ton_per_ha', 8, 2);
            $table->string('weather_condition', 60)->default('Normal');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_records');
        Schema::dropIfExists('agricultural_logs');
        Schema::dropIfExists('agricultural_lands');
        Schema::dropIfExists('farmer_groups');
    }
};