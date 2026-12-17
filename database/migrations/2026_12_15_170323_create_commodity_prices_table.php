<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commodities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('category', 60); // Pangan Pokok, Hortikultura, Sayuran, Palawija
            $table->string('unit', 30)->default('kg');
            $table->decimal('current_price', 12, 2);
            $table->decimal('previous_price', 12, 2)->nullable();
            $table->string('trend', 20)->default('stable'); // up, down, stable
            $table->decimal('change_percent', 6, 2)->default(0);
            $table->string('market_source', 150)->default('Pasar Desa Penambangan');
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commodity_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commodity_id')->constrained('commodities')->cascadeOnDelete();
            $table->decimal('price', 12, 2);
            $table->date('recorded_date');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['commodity_id', 'recorded_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commodity_price_histories');
        Schema::dropIfExists('commodities');
    }
};