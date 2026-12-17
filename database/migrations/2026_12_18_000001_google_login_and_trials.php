<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique();
            $table->string('avatar_url')->nullable();
            $table->string('password')->nullable()->change();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_days')->nullable()->after('duration_months'); // isi untuk paket harian/trial
            $table->boolean('is_trial')->default(false)->after('duration_days');
            $table->string('badge', 40)->nullable(); // mis. "Terlaris", "Hemat 30%"
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'duration_months']);
        });
    }

    public function down(): void
    {
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['duration_days', 'is_trial', 'badge']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['google_id', 'avatar_url']));
    }
};
