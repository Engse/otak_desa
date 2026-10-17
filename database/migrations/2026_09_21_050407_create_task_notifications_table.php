<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifikasi pekerjaan/tugas yang belum selesai untuk staff. Bersifat
 * polymorphic supaya bisa merujuk ke Disposisi, Pengaduan, atau
 * Pengajuan Surat yang butuh tindak lanjut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->nullableMorphs('notifiable');
            $table->string('title');
            $table->text('message');
            $table->boolean('is_completed')->default(false);
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_completed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_notifications');
    }
};
