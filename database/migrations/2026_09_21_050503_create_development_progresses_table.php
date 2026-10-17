<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Progress pembangunan (laporan berkala per program, mis. mingguan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('development_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('village_program_id')->constrained('village_programs')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('percentage')->default(0)->comment('0-100');
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->string('location')->nullable();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reported_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('development_progress');
    }
};