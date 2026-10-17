<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log riwayat perubahan status pengajuan surat (jejak audit),
 * juga dipakai untuk menyusun linimasa "Riwayat pelayanan warga".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->constrained('letter_requests')->cascadeOnDelete();
            $table->string('status');
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete()
                ->comment('Null berarti perubahan otomatis oleh sistem/AI');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_request_logs');
    }
};
