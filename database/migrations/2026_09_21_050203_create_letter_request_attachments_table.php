<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Upload dokumen persyaratan. Satu pengajuan bisa punya banyak lampiran
 * (KTP, KK, foto usaha, dll) - karena itu dipisah dari letter_requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_request_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->constrained('letter_requests')->cascadeOnDelete();
            $table->string('document_name')->comment('Mis. KTP, KK, Foto Usaha');
            $table->string('file_path');
            $table->string('file_type', 20)->nullable();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_request_attachments');
    }
};
