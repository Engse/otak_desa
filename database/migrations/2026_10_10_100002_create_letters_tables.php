<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sekretariat: surat masuk (+ riwayat status) dan surat keluar (alur persetujuan).
 * Disposisi memakai tabel dispositions yang sudah ada (relasi morph related_type/related_id).
 *
 * Status surat masuk : new -> pending_disposition -> in_progress -> done -> archived
 * Persetujuan keluar : draft -> submitted -> approved | rejected(-> draft)
 * Pengiriman keluar  : not_sent -> sent (hanya setelah approved)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->string('agenda_number', 30)->unique()->comment('Nomor agenda otomatis, mis. SM-2026-0001');
            $table->string('letter_number', 100)->comment('Nomor surat dari pengirim');
            $table->string('sender', 150);
            $table->string('subject', 255);
            $table->date('letter_date');
            $table->date('received_date');
            $table->string('priority', 10)->default('normal')->comment('low|normal|high|urgent');
            $table->string('required_action', 150)->nullable();
            $table->string('status', 30)->default('new')->comment('new|pending_disposition|in_progress|done|archived');
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('priority');
            $table->index('received_date');
            $table->index('sender');
        });

        Schema::create('incoming_letter_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_letter_id')->constrained('incoming_letters')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['incoming_letter_id', 'created_at']);
        });

        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 60)->nullable()->unique()->comment('Diberikan saat disetujui, mis. SK-2026-0001');
            $table->string('destination', 150);
            $table->string('subject', 255);
            $table->date('letter_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approval_status', 20)->default('draft')->comment('draft|submitted|approved|rejected');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('delivery_status', 20)->default('not_sent')->comment('not_sent|sent');
            $table->timestamp('sent_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();

            $table->index('approval_status');
            $table->index('delivery_status');
            $table->index('letter_date');
            $table->index('destination');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outgoing_letters');
        Schema::dropIfExists('incoming_letter_logs');
        Schema::dropIfExists('incoming_letters');
    }
};
