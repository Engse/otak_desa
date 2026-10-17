<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan surat warga. Sengaja TIDAK mewajibkan akun (user_id nullable)
 * karena portal publik desa memakai alur berbasis NIK tanpa login,
 * namun tetap bisa ditautkan ke akun bila warga memilikinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique()->comment('Mis. SRT-2026-001');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('letter_type_id')->constrained('letter_types')->restrictOnDelete();
            $table->string('nik', 16);
            $table->string('applicant_name');
            $table->string('phone_number');
            $table->text('address')->nullable();
            $table->text('purpose')->nullable()->comment('Keperluan surat');
            $table->enum('status', [
                'submitted', 'verified', 'processing', 'needs_revision', 'approved', 'rejected', 'completed',
            ])->default('submitted');
            $table->text('rejection_reason')->nullable();
            $table->text('ai_check_result')->nullable()->comment('Hasil pengecekan kelengkapan dokumen oleh AI');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();

            $table->index(['nik']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_requests');
    }
};
