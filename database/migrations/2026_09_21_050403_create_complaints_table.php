<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaduan masyarakat. Mendukung pelapor anonim (user_id nullable,
 * reporter_name bisa "Anonim") maupun pelapor yang tercatat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('complaint_number')->unique()->comment('Mis. PGD-2026-001');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_name')->default('Anonim');
            $table->string('reporter_contact')->nullable();
            $table->string('category')->nullable();
            $table->string('subject');
            $table->text('description');
            $table->string('attachment')->nullable();
            $table->string('location')->nullable();
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
