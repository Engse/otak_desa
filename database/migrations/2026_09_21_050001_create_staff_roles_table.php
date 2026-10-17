<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jabatan/posisi perangkat desa (mis. Kepala Desa, Sekretaris Desa,
 * Kaur Keuangan, Kasi Pelayanan, Operator). Berbeda dari kolom
 * `users.role` (warga/staff/kades) yang hanya menandai TIPE akun;
 * `staff_role_id` di tabel users menandai JABATAN spesifik yang
 * menentukan hak akses granular lewat tabel `permissions`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_roles');
    }
};
