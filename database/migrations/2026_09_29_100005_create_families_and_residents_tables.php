<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data kependudukan (DUMMY). NIK & No. KK di seeder adalah angka acak,
 * bukan data pribadi nyata. Statistik publik hanya menampilkan agregat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('no_kk', 16)->unique();
            $table->string('head_name');
            $table->text('address')->nullable();
            $table->string('rt', 3);
            $table->string('rw', 3);
            $table->string('dusun', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();
            $table->string('nik', 16)->unique();
            $table->string('name');
            $table->string('gender', 1)->comment('L / P');
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('religion', 30)->nullable();
            $table->string('education', 60)->nullable();
            $table->string('occupation', 80)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('family_relation', 40)->nullable();
            $table->string('rt', 3);
            $table->string('rw', 3);
            $table->string('dusun', 60)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('gender');
            $table->index(['rw', 'rt']);
            $table->index('education');
            $table->index('occupation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('residents');
        Schema::dropIfExists('families');
    }
};
