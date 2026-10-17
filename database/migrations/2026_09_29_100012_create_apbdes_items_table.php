<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * APBDes per komponen (pendapatan, belanja, pembiayaan) untuk dashboard
 * transparansi anggaran. Realisasi bulanan per program tetap di budget_realizations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apbdes_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('component', 20)->comment('pendapatan | belanja | pembiayaan');
            $table->string('category', 80)->comment('Bidang / sumber, mis. Dana Desa, Bidang Pembangunan');
            $table->string('name');
            $table->decimal('budget', 15, 2)->default(0);
            $table->decimal('realized', 15, 2)->default(0);
            $table->foreignId('village_program_id')->nullable()->constrained('village_programs')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['year', 'component']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apbdes_items');
    }
};
