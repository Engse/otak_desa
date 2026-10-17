<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PIN staff sebelumnya disimpan sebagai string(6) POLOS (plaintext) dan
 * dibandingkan langsung di StaffAuthController. Ini celah keamanan besar
 * (lihat audit Fase 1) - PIN sekarang di-hash dengan Hash::make() seperti
 * password, sehingga kolom perlu diperlebar agar muat hash bcrypt (~60 char).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pin', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pin', 6)->nullable()->change();
        });
    }
};
