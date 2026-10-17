<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifikasi ke warga ketika pengajuan selesai/berubah status.
 * Dikirim lewat kontak (WA/SMS/email) karena warga umumnya tidak login.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->constrained('letter_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_contact')->nullable()->comment('No. HP/email tujuan notifikasi');
            $table->string('title');
            $table->text('message');
            $table->enum('channel', ['app', 'whatsapp', 'sms', 'email'])->default('whatsapp');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_notifications');
    }
};
