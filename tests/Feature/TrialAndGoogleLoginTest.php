<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class TrialAndGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'csecret']);
    }

    private function trialPlan(): Plan
    {
        return Product::where('slug', 'vpn-remote')->firstOrFail()->trialPlan();
    }

    public function test_prices_are_seeded_and_trial_hidden_from_regular_plans(): void
    {
        $product = Product::where('slug', 'vpn-remote')->firstOrFail();
        $this->assertSame(8000, (int) $product->activePlans()->where('duration_months', 1)->value('price'));
        $this->assertFalse($product->activePlans()->where('is_trial', true)->exists());
        $this->assertSame(0, (int) $this->trialPlan()->price);
        $this->get('/')->assertOk()->assertSee('Coba gratis');
    }

    public function test_trial_activates_without_payment_and_only_once(): void
    {
        $user = User::factory()->create(['phone' => '081234567890']);
        $plan = $this->trialPlan();

        $this->actingAs($user)->post(route('order.store', $plan), ['agree' => '1'])->assertRedirect();
        $inv = Invoice::firstOrFail();
        $this->assertSame('paid', $inv->status);
        $this->assertSame(0, (int) $inv->total);
        $svc = Service::firstOrFail();
        $this->assertEqualsWithDelta(now()->addDays(3)->timestamp, $svc->expires_at->timestamp, 120);

        $this->actingAs($user)->post(route('order.store', $plan), ['agree' => '1'])->assertSessionHasErrors('plan');
        $this->assertSame(1, Invoice::count());
    }

    public function test_trial_asks_phone_inline_and_activates(): void
    {
        $user = User::factory()->create(['phone' => null]);
        $plan = $this->trialPlan();
        $this->actingAs($user)->get(route('order.create', $plan))->assertOk()->assertSee('Nomor WhatsApp')->assertSee('Aktifkan trial gratis');
        $this->actingAs($user)->post(route('order.store', $plan), ['agree' => '1'])->assertSessionHasErrors('phone');
        $this->assertSame(0, Invoice::count());

        $this->actingAs($user)->post(route('order.store', $plan), ['agree' => '1', 'phone' => '081234567890'])->assertRedirect();
        $this->assertSame('081234567890', $user->fresh()->phone);
        $this->assertSame('paid', Invoice::firstOrFail()->status);

        // sudah dipakai: tombol trial hilang dan halaman trial diarahkan ke paket berbayar
        $this->actingAs($user)->get(route('order.create', $plan))->assertRedirect();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('Mulai trial gratis');
    }

    public function test_guest_trial_flow_returns_to_trial_after_google_login(): void
    {
        $plan = $this->trialPlan();
        $this->get(route('order.create', $plan))->assertRedirect('/login');
        $this->fakeGoogle('g-9', 'trial@example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('order.create', $plan));
    }

    public function test_products_page_shows_monthly_price_not_yearly_equivalent(): void
    {
        $this->get('/produk')->assertOk()->assertSee('8.000')->assertDontSee('6.250');
        $this->get('/produk/vpn-remote')->assertOk()->assertSee('setara')->assertDontSee('Aktif otomatis setelah bayar');
    }

    private function fakeGoogle(string $id, string $email, bool $verified = true): void
    {
        $g = (new SocialiteUser)->setRaw(['email_verified' => $verified])->map([
            'id' => $id, 'name' => 'Teknisi Test', 'email' => $email, 'avatar' => 'https://example.com/a.png',
        ]);
        $provider = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_google_login_creates_user_and_asks_phone(): void
    {
        $this->fakeGoogle('g-1', 'Baru@Example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));

        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertSame('g-1', $user->google_id);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_login_links_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'lama@example.com', 'phone' => '081200000000']);
        $this->fakeGoogle('g-2', 'lama@example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));
        $this->assertSame('g-2', $user->fresh()->google_id);
        $this->assertSame(1, User::where('email', 'lama@example.com')->count());
    }

    public function test_google_login_rejects_unverified_email(): void
    {
        $this->fakeGoogle('g-3', 'x@example.com', verified: false);
        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_google_routes_hidden_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/auth/google')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Masuk dengan Google');
    }
}
