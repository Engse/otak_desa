<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sistem antrean pelayanan kantor desa. Nama tabel `service_queues`
 * (bukan `queues`) untuk menghindari ambiguitas dengan sistem job queue
 * bawaan Laravel (tabel `jobs`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_queues', function (Blueprint $table) {
            $table->id();
            $table->string('queue_number')->comment('Mis. A-01');
            $table->foreignId('service_counter_id')->nullable()->constrained('service_counters')->nullOnDelete();
            $table->foreignId('letter_type_id')->nullable()->constrained('letter_types')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resident_name');
            $table->string('phone_number')->nullable();
            $table->enum('status', ['waiting', 'called', 'serving', 'served', 'skipped', 'canceled'])
                ->default('waiting');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->date('queue_date')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_queues');
    }
};
