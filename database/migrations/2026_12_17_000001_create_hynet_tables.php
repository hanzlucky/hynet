<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->index(); // customer | admin | support
            $table->string('phone', 30)->nullable();
            $table->string('company')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('type', 30)->index(); // vpn_remote | vpn_speedtest | ip_public | genieacs
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->string('icon', 40)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('duration_months');
            $table->unsignedBigInteger('price');            // rupiah
            $table->unsignedBigInteger('original_price')->nullable();
            $table->json('specs')->nullable();              // bandwidth, port, dll.
            $table->string('lynk_url')->nullable();         // tautan produk Lynk.id (opsional)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'duration_months']);
        });

        Schema::create('nodes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('public_host');                  // hostname untuk pelanggan, mis. vpn-jkt.hynet.my.id
            $table->string('api_host');                     // IP privat CHR untuk API-SSL
            $table->unsignedInteger('api_port')->default(8729);
            $table->boolean('api_tls')->default(true);
            $table->text('api_username')->nullable();       // terenkripsi
            $table->text('api_password')->nullable();       // terenkripsi
            $table->string('routeros_version', 20)->nullable();
            $table->string('vpn_pool_cidr')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('node_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | provisioning | active | suspended | terminated | failed
            $table->string('provisioning_status', 30)->default('waiting'); // waiting | queued | done | manual | error
            $table->text('provisioning_error')->nullable();
            $table->string('username')->nullable()->unique();
            $table->text('secret')->nullable();             // terenkripsi
            $table->text('config')->nullable();             // JSON terenkripsi
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('last_reminder_at')->nullable();
            $table->unsignedTinyInteger('last_reminder_days')->nullable();
            $table->timestamps();
        });

        Schema::create('ip_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address', 45)->unique();
            $table->string('prefix', 50)->nullable();
            $table->foreignId('service_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('reserved_until')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type', 10)->default('percent'); // percent | fixed
            $table->unsignedBigInteger('value');
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedBigInteger('min_amount')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete(); // terisi untuk perpanjangan
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10)->default('new'); // new | renew
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total');
            $table->string('status', 20)->default('unpaid')->index(); // unpaid | paid | expired | cancelled | refunded
            $table->string('gateway', 20)->nullable();
            $table->string('gateway_ref')->nullable()->index();
            $table->text('payment_payload')->nullable(); // data QRIS (qr string / url) dari gateway
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_key');                    // kunci idempotency dari gateway
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->json('payload');
            $table->string('result', 30)->default('received'); // received | applied | ignored | rejected
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event_key']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject');
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('open')->index(); // open | answered | customer_reply | closed
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'audit_logs', 'ticket_messages', 'tickets', 'payment_events', 'invoices', 'coupons', 'ip_addresses', 'services', 'nodes', 'plans', 'products'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'phone', 'company', 'is_active']));
    }
};
