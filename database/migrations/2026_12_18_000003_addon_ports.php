<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Harga port remote tambahan per port per bulan. Kosong = add-on tidak dijual.
            $table->unsignedInteger('addon_port_price')->nullable()->after('icon');
        });
        Schema::table('invoices', function (Blueprint $table) {
            // Jumlah port tambahan yang ditagih pada invoice ini (add-on baru atau ikut perpanjangan).
            $table->unsignedSmallInteger('addon_ports')->default(0)->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('addon_port_price'));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('addon_ports'));
    }
};
