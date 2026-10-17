<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu baris konfigurasi identitas & konten profil desa yang bisa diedit
 * staff/kades (visi, misi, sambutan, alamat kantor, kontak), dipisah dari
 * Blade statis supaya kontennya tidak hardcode. Field source_* dipakai
 * untuk mencatat asal data publik sesuai prinsip anti-fabrikasi (lihat
 * master prompt bagian B & AC): setiap fakta yang diambil dari luar wajib
 * bisa ditelusuri sumbernya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('village_name')->default('Desa Penambangan');
            $table->string('district_name')->default('Kecamatan Balongbendo');
            $table->string('regency_name')->default('Kabupaten Sidoarjo');
            $table->string('province_name')->default('Jawa Timur');
            $table->text('vision')->nullable();
            $table->json('missions')->nullable()->comment('Array string poin-poin misi');
            $table->text('history')->nullable();
            $table->text('welcome_message')->nullable()->comment('Sambutan Kepala Desa');
            $table->string('office_address')->nullable();
            $table->string('office_phone')->nullable();
            $table->string('office_email')->nullable();
            $table->string('service_hours')->nullable();
            $table->unsignedInteger('dusun_count')->nullable();
            $table->json('boundaries')->nullable()->comment('Batas wilayah utara/selatan/timur/barat');
            $table->string('source_url')->nullable();
            $table->string('source_type')->nullable()->comment('mis. wikipedia, berita_resmi, blog_bpd, dummy');
            $table->text('source_note')->nullable()->comment('Keterangan/atribusi ditampilkan di halaman publik');
            $table->timestamp('scraped_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_profiles');
    }
};
