<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BillingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['hynet.payment.midtrans.server_key' => 'SB-test-key', 'hynet.payment.lynk.merchant_key' => 'lynk-key']);
        Notification::fake();
    }

    private function customer(): User
    {
        return User::factory()->create(['phone' => '081234567890']);
    }

    private function midtransPayload(Invoice $inv, string $status = 'settlement', ?int $amount = null): array
    {
        $gross = number_format($amount ?? $inv->total, 2, '.', '');
        $p = ['order_id' => $inv->number, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => $status, 'transaction_id' => 'trx-'.$inv->id, 'fraud_status' => 'accept'];
        $p['signature_key'] = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].'SB-test-key');

        return $p;
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/produk', '/produk/genieacs-cloud', '/dokumentasi', '/kontak', '/login', '/register'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_registration_requires_terms_and_phone(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345'])
            ->assertSessionHasErrors(['phone', 'terms']);

        $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'phone' => '081234567890', 'password' => 'rahasia12345', 'password_confirmation' => 'rahasia12345', 'terms' => '1'])
            ->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', ['email' => 'a@example.com', 'role' => 'customer']);
    }

    public function test_customer_cannot_access_admin_panel(): void
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
    }

    public function test_order_then_midtrans_webhook_activates_once(): void
    {
        $user = $this->customer();
        $plan = Plan::where('duration_months', 3)->first();

        $this->actingAs($user)->post(route('order.store', $plan), ['agree' => '1'])->assertRedirect();
        $inv = Invoice::firstOrFail();
        $this->assertSame('unpaid', $inv->status);
        $this->actingAs($user)->get(route('invoices.show', $inv))->assertOk();

        Http::fake(['*/v2/'.$inv->number.'/status' => Http::response($this->midtransPayload($inv))]);

        $payload = $this->midtransPayload($inv);
        $this->postJson('/webhooks/midtrans', $payload)->assertOk()->assertJson(['result' => 'applied']);
        $this->postJson('/webhooks/midtrans', $payload)->assertOk(); // duplikat

        $this->assertSame('paid', $inv->fresh()->status);
        $this->assertSame(1, Service::count());
        $svc = Service::first();
        $this->assertSame('manual', $svc->provisioning_status);
        $this->assertNotNull($svc->username);
        $this->assertEqualsWithDelta(now()->addMonthsNoOverflow(3)->timestamp, $svc->expires_at->timestamp, 5);
    }

    public function test_invalid_signature_rejected(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->post(route('order.store', Plan::first()), ['agree' => '1']);
        $p = $this->midtransPayload(Invoice::first());
        $p['signature_key'] = str_repeat('0', 128);
        $this->postJson('/webhooks/midtrans', $p)->assertStatus(401);
        $this->assertSame('unpaid', Invoice::first()->status);
    }

    public function test_amount_mismatch_is_rejected(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->post(route('order.store', Plan::first()), ['agree' => '1']);
        $inv = Invoice::first();
        Http::fake(['*' => Http::response([], 500)]);
        $this->postJson('/webhooks/midtrans', $this->midtransPayload($inv, 'settlement', 1000))->assertJson(['result' => 'rejected']);
        $this->assertSame('unpaid', $inv->fresh()->status);
    }

    public function test_lynk_webhook_with_invoice_number(): void
    {
        config(['hynet.payment.default' => 'lynk']);
        $user = $this->customer();
        $this->actingAs($user)->post(route('order.store', Plan::first()), ['agree' => '1']);
        $inv = Invoice::first();

        $payload = ['refId' => 'LYNK-1', 'message_id' => 'm1', 'amount' => (string) $inv->total, 'note' => 'Invoice '.$inv->number];
        $sig = hash('sha256', $payload['amount'].'LYNK-1'.'m1'.'lynk-key');
        $this->postJson('/webhooks/lynk', $payload, ['X-Lynk-Signature' => $sig])->assertJson(['result' => 'applied']);
        $this->assertSame('paid', $inv->fresh()->status);

        // tanpa nomor invoice: disimpan untuk dicocokkan manual
        $p2 = ['refId' => 'LYNK-2', 'message_id' => 'm2', 'amount' => '25000'];
        $this->postJson('/webhooks/lynk', $p2, ['X-Lynk-Signature' => hash('sha256', '25000LYNK-2m2lynk-key')])->assertJson(['result' => 'ignored']);
    }

    public function test_renewal_extends_and_lifecycle_suspends(): void
    {
        $user = $this->customer();
        $plan = Plan::where('duration_months', 1)->first();
        $svc = Service::create(['user_id' => $user->id, 'product_id' => $plan->product_id, 'plan_id' => $plan->id, 'status' => 'active', 'provisioning_status' => 'done', 'username' => 'u1', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addDays(2)]);

        $this->actingAs($user)->post(route('services.renew', $svc), ['plan_id' => $plan->id])->assertRedirect();
        $inv = Invoice::where('type', 'renew')->firstOrFail();
        app(\App\Services\PaymentService::class)->markPaid($inv, 'manual', 'test');
        $this->assertEqualsWithDelta(now()->addDays(2)->addMonthNoOverflow()->timestamp, $svc->fresh()->expires_at->timestamp, 5);

        $svc->update(['expires_at' => now()->subDays(3)]);
        $this->artisan('hynet:lifecycle')->assertSuccessful();
        $this->assertSame('suspended', $svc->fresh()->status);
    }

    public function test_users_cannot_see_others_invoices(): void
    {
        $a = $this->customer();
        $this->actingAs($a)->post(route('order.store', Plan::first()), ['agree' => '1']);
        $inv = Invoice::first();
        $this->actingAs($this->customer())->get(route('invoices.show', $inv))->assertNotFound();
    }
}
