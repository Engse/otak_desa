<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sakip_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->string('doc_type', 40)->default('laporan_kinerja')
                ->comment('perjanjian_kinerja | laporan_kinerja | rencana_kinerja');
            $table->decimal('target_value', 6, 2)->nullable();
            $table->decimal('realized_value', 6, 2)->nullable();
            $table->decimal('performance_score', 5, 2)->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();

            $table->index('year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sakip_reports');
    }
};
