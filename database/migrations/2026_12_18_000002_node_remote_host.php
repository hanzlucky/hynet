<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            // Hostname alamat remote pelanggan, mis. remote.hynet.my.id (DNS only, bukan proxied).
            $table->string('remote_host')->nullable()->after('public_host');
        });
    }

    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn('remote_host');
        });
    }
};
