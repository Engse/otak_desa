<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori dokumen desa: RPJMDes, RKPDes, APBDes, Perdes, SOP, Laporan, dll.
 * Dibuat sebagai tabel terpisah (bukan enum) supaya staff bisa menambah
 * kategori baru tanpa perlu migration baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable()->comment('Nama ikon Lucide, mis. file-text');
            $table->text('description')->nullable();
            $table->unsignedInteger('order_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_categories');
    }
};
