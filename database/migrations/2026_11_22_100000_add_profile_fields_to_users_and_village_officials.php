<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('phone_number');
            }
            if (! Schema::hasColumn('users', 'office_address')) {
                $table->string('office_address')->nullable()->after('photo_path');
            }
            if (! Schema::hasColumn('users', 'period')) {
                $table->string('period')->nullable()->after('office_address');
            }
            if (! Schema::hasColumn('users', 'vision')) {
                $table->text('vision')->nullable()->after('period');
            }
            if (! Schema::hasColumn('users', 'missions')) {
                $table->text('missions')->nullable()->after('vision');
            }
        });

        Schema::table('village_officials', function (Blueprint $table) {
            if (! Schema::hasColumn('village_officials', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('village_officials', 'email')) {
                $table->string('email')->nullable()->after('position');
            }
            if (! Schema::hasColumn('village_officials', 'phone_number')) {
                $table->string('phone_number')->nullable()->after('email');
            }
            if (! Schema::hasColumn('village_officials', 'office_address')) {
                $table->string('office_address')->nullable()->after('phone_number');
            }
            if (! Schema::hasColumn('village_officials', 'period')) {
                $table->string('period')->nullable()->after('office_address');
            }
            if (! Schema::hasColumn('village_officials', 'vision')) {
                $table->text('vision')->nullable()->after('period');
            }
            if (! Schema::hasColumn('village_officials', 'missions')) {
                $table->text('missions')->nullable()->after('vision');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'office_address', 'period', 'vision', 'missions']);
        });

        Schema::table('village_officials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['email', 'phone_number', 'office_address', 'period', 'vision', 'missions']);
        });
    }
};
