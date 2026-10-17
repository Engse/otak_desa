<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peringatan/alert untuk dokumen tidak lengkap, SOP kedaluwarsa,
 * program tanpa laporan progress, dll. Bersifat polymorphic supaya
 * satu tabel alert bisa dipakai lintas modul (Document, LetterRequest,
 * VillageProgram, ...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_alerts', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('alertable');
            $table->string('alert_type')->comment('Mis. dokumen_kadaluarsa, persyaratan_kurang');
            $table->string('title');
            $table->text('message');
            $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');
            $table->enum('status', ['active', 'resolved', 'ignored'])->default('active');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'severity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_alerts');
    }
};
