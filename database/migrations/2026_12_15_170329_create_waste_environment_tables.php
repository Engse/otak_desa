<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('account_number', 30)->unique();
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();
            $table->string('holder_name');
            $table->string('dusun', 100);
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('phone', 30)->nullable();
            $table->decimal('total_weight_kg', 10, 2)->default(0);
            $table->unsignedInteger('points_balance')->default(0);
            $table->decimal('cash_balance', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('waste_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waste_bank_account_id')->constrained('waste_bank_accounts')->cascadeOnDelete();
            $table->date('deposit_date');
            $table->string('waste_category', 30); // organik, plastik, kertas, logam, kaca
            $table->decimal('weight_kg', 8, 2);
            $table->decimal('price_per_kg', 10, 2);
            $table->decimal('total_value', 12, 2);
            $table->unsignedInteger('points_earned')->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('waste_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('area_name', 150);
            $table->string('day_of_week', 50);
            $table->string('time_slot', 60);
            $table->string('waste_type', 100);
            $table->string('officer_name', 120);
            $table->string('vehicle_info', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('environmental_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_number', 30)->unique();
            $table->string('reporter_name');
            $table->string('reporter_phone', 30)->nullable();
            $table->string('dusun', 100);
            $table->string('location_detail');
            $table->string('issue_type', 50); // tumpukan_sampah, saluran_tersumbat, pembakaran_liar, pencemaran_air, lainnya
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 30)->default('dilaporkan'); // dilaporkan, diproses, selesai
            $table->text('staff_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('environmental_reports');
        Schema::dropIfExists('waste_schedules');
        Schema::dropIfExists('waste_deposits');
        Schema::dropIfExists('waste_bank_accounts');
    }
};