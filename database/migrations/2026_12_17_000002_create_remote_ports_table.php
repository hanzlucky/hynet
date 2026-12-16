<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->string('public_ip', 45)->nullable()->after('public_host');   // IP publik CHR untuk dst-nat
            $table->string('vpn_local_address', 45)->nullable()->after('vpn_pool_cidr'); // IP CHR di sisi tunnel
            $table->text('ipsec_secret')->nullable();                           // terenkripsi
            $table->unsignedInteger('port_range_start')->default(20000);
            $table->unsignedInteger('port_range_end')->default(59999);
        });

        Schema::create('remote_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('node_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('public_port');
            $table->string('label', 60);
            $table->string('target_host', 45)->nullable(); // 'router' = router pelanggan; null = belum diisi
            $table->unsignedInteger('target_port');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['node_id', 'public_port']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->unique(['node_id', 'ip_address']);
        });
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $t) => $t->dropUnique(['node_id', 'ip_address']));
        Schema::dropIfExists('remote_ports');
        Schema::table('nodes', fn (Blueprint $t) => $t->dropColumn(['public_ip', 'vpn_local_address', 'ipsec_secret', 'port_range_start', 'port_range_end']));
    }
};
