<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip dokumen warga, terorganisir berdasarkan NIK/warga dan jenis
 * layanan (letter_type). Bisa berasal dari sebuah pengajuan surat
 * (letter_request_id) atau diarsipkan manual oleh petugas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->nullable()->constrained('letter_requests')->nullOnDelete();
            $table->foreignId('letter_type_id')->nullable()->constrained('letter_types')->nullOnDelete()
                ->comment('Untuk pengelompokan arsip berdasarkan jenis layanan');
            $table->string('nik', 16);
            $table->string('resident_name');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_name');
            $table->string('file_path');
            $table->string('file_type', 20)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('archived_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('archived_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['nik']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resident_archives');
    }
};
