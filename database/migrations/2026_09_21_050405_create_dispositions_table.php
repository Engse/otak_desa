<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Disposisi/penugasan antar perangkat desa. Bersifat polymorphic supaya
 * satu disposisi bisa merujuk ke sebuah Pengaduan ATAU Pengajuan Surat
 * tanpa perlu tabel disposisi terpisah untuk tiap modul.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositions', function (Blueprint $table) {
            $table->id();
            $table->string('disposition_number')->unique()->comment('Mis. DSP-2026-001');
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->nullableMorphs('related');
            $table->string('subject');
            $table->text('instruction')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'done', 'rejected'])->default('pending');
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositions');
    }
};
