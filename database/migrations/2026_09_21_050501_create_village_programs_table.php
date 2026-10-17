<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('village_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable()->unique();
            $table->text('description')->nullable();
            $table->enum('category', ['fisik', 'non_fisik'])->default('fisik');
            $table->decimal('budget_planned', 15, 2)->default(0);
            $table->string('funding_source')->nullable()->comment('Mis. Dana Desa, APBD, Swadaya');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['planned', 'ongoing', 'completed', 'delayed'])->default('planned');
            $table->foreignId('pic_user_id')->constrained('users')->restrictOnDelete()
                ->comment('Penanggung jawab program');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('village_programs');
    }
};
