<?php

namespace Tests\Feature;

use App\Jobs\ProvisionServiceJob;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Provisioning\RouterOsProvisioner;
use App\Provisioning\ScriptBuilder;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeRouterOs;
use Tests\TestCase;

class VpnRemoteProvisioningTest extends TestCase
{
    use RefreshDatabase;

    private FakeRouterOs $ros;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        config(['hynet.provisioning.driver' => 'routeros']);
        \App\Models\Node::all()->each->update(['ipsec_secret' => 'psk-test']);
        $this->ros = new FakeRouterOs;
        $this->app->bind(RouterOsProvisioner::class, fn () => new RouterOsProvisioner($this->ros));
    }

    private function buyVpnRemote(User $user): Service
    {
        $plan = Product::where('type', 'vpn_remote')->first()->plans()->where('duration_months', 1)->first();
        $this->actingAs($user)->post(route('order.store', $plan), ['agree' => '1']);
        $inv = Invoice::latest('id')->first();
        app(PaymentService::class)->markPaid($inv, 'manual', 'test-'.$inv->id);

        return Service::latest('id')->first();
    }

    public function test_paid_order_creates_ppp_user_and_port_forwards_on_chr(): void
    {
        $svc = $this->buyVpnRemote(User::factory()->create(['phone' => '0812']));

        $this->assertSame('active', $svc->status);
        $this->assertSame('done', $svc->provisioning_status);
        $this->assertSame('10.100.0.2', $svc->ip_address);
        $this->assertCount(1, $svc->remotePorts);
        $this->assertSame([20000], $svc->remotePorts->pluck('public_port')->all());

        $secrets = $this->ros->items('/ppp/secret');
        $this->assertCount(1, $secrets);
        $this->assertSame($svc->username, $secrets[0]['name']);
        $this->assertSame('10.100.0.2', $secrets[0]['remote-address']);
        $this->assertSame('hynet-remote', $secrets[0]['profile']);

        $nat = $this->ros->items('/ip/firewall/nat');
        $this->assertCount(2, $nat); // dst-nat port + src-nat balasan
        $this->assertSame('src-nat', $nat[1]['action']);
        $this->assertSame('10.100.0.2', $nat[1]['dst-address']);
        $this->assertSame('10.100.0.1', $nat[1]['to-addresses']);
        $this->assertSame('157.15.66.253', $nat[0]['dst-address']);
        $this->assertSame('10.100.0.2', $nat[0]['to-addresses']);

        // pelanggan kedua mendapat IP & port berikutnya
        $svc2 = $this->buyVpnRemote(User::factory()->create(['phone' => '0813']));
        $this->assertSame('10.100.0.3', $svc2->ip_address);
        $this->assertSame(20001, $svc2->remotePorts->first()->public_port);
        $this->assertCount(4, $this->ros->items('/ip/firewall/nat'));
    }

    public function test_expiry_isolates_and_renewal_reactivates(): void
    {
        $user = User::factory()->create(['phone' => '0812']);
        $svc = $this->buyVpnRemote($user);
        $this->ros->tables['/ppp/active']['*99'] = ['.id' => '*99', 'name' => $svc->username];

        $svc->update(['expires_at' => now()->subDays(2)]);
        $this->artisan('hynet:lifecycle')->assertSuccessful();

        $svc->refresh();
        $this->assertSame('suspended', $svc->status);
        $this->assertSame('true', $this->ros->items('/ppp/secret')[0]['disabled']);
        $this->assertEmpty($this->ros->items('/ppp/active'));
        foreach ($this->ros->items('/ip/firewall/nat') as $r) {
            $this->assertSame('true', $r['disabled']);
        }

        $plan = $svc->plan;
        $this->actingAs($user)->post(route('services.renew', $svc), ['plan_id' => $plan->id]);
        app(PaymentService::class)->markPaid(Invoice::where('type', 'renew')->first(), 'manual', 'renew');

        $svc->refresh();
        $this->assertSame('active', $svc->status);
        $this->assertTrue($svc->expires_at->isFuture());
        $this->assertSame('false', $this->ros->items('/ppp/secret')[0]['disabled']);
    }

    public function test_customer_script_contains_tunnel_and_nat_for_targets(): void
    {
        $user = User::factory()->create(['phone' => '0812']);
        $svc = $this->buyVpnRemote($user);
        $olt = $svc->remotePorts[0]; // satu-satunya port, dialihkan dari Winbox ke OLT

        $this->actingAs($user)->put(route('services.ports', $svc), ['ports' => [
            $olt->id => ['label' => 'OLT ZTE', 'target_host' => '192.168.100.2', 'target_port' => 80],
        ]])->assertRedirect();
        $this->actingAs($user)->put(route('services.ports', $svc), ['ports' => [
            $olt->id => ['label' => 'OLT', 'target_host' => '8.8.8.8', 'target_port' => 80],
        ]])->assertSessionHasErrors('ports');

        $script = ScriptBuilder::customer($svc->fresh());
        $this->assertStringContainsString('/interface l2tp-client add name=hynet-remote connect-to=vpn-jkt.hynet.my.id user="'.$svc->username.'"', $script);
        $this->assertStringContainsString('dst-port=20000 action=dst-nat to-addresses=192.168.100.2 to-ports=80', $script);
        $this->assertStringContainsString('src-address=10.100.0.1 dst-address=192.168.100.2', $script);
        $this->assertStringNotContainsString('to-ports=8291', $script);
        $this->assertStringContainsString('http://remote.hynet.my.id:20000', $script);

        $this->assertStringContainsString('sstp-client add', ScriptBuilder::customer($svc->fresh(), 'sstp'));

        $this->actingAs($user)->get(route('services.show', $svc))->assertOk()->assertSee('Script untuk router MikroTik Anda')->assertSee('http://remote.hynet.my.id:20000');
    }

    public function test_manual_mode_still_allocates_and_shows_chr_script(): void
    {
        config(['hynet.provisioning.driver' => 'manual']);
        $svc = $this->buyVpnRemote(User::factory()->create(['phone' => '0812']));

        $this->assertSame('manual', $svc->provisioning_status);
        $this->assertNotNull($svc->ip_address);
        $this->assertCount(1, $svc->remotePorts);
        $this->assertStringContainsString('/ppp secret add name="'.$svc->username.'"', ScriptBuilder::chr($svc));
        $this->assertEmpty($this->ros->items('/ppp/secret'));
    }

    public function test_remote_address_uses_configurable_remote_host(): void
    {
        $svc = $this->buyVpnRemote(User::factory()->create(['phone' => '081234567890']))->fresh(['remotePorts', 'node']);
        $winbox = ScriptBuilder::accessList($svc)[0]['address'];
        $this->assertSame('remote.hynet.my.id:20000', $winbox);
        $this->assertStringContainsString('connect-to=vpn-jkt.hynet.my.id', ScriptBuilder::customer($svc));
        $this->assertStringContainsString('# Alamat remote Anda:', ScriptBuilder::customer($svc));

        $svc->node->update(['remote_host' => 'remote1.hynet.my.id']);
        $this->assertSame('remote1.hynet.my.id:20000', ScriptBuilder::accessList($svc->fresh(['remotePorts', 'node']))[0]['address']);
        $this->actingAs($svc->user)->get(route('services.show', $svc))->assertOk()->assertSee('remote1.hynet.my.id:20000');
    }

    public function test_chr_check_reports_missing_prerequisites_and_success(): void
    {
        \App\Models\Node::all()->each->update(['api_username' => 'hynet-api', 'api_password' => 'x']);
        $this->artisan('hynet:chr-check')->expectsOutputToContain('[BELUM]')->assertFailed();

        $this->ros->tables['/ppp/profile'] = [
            '*a' => ['.id' => '*a', 'name' => 'hynet-remote'],
            '*b' => ['.id' => '*b', 'name' => 'hynet-speedtest'],
        ];
        \App\Models\Node::all()->each->update(['ipsec_secret' => 'psk-test']);
        $this->artisan('hynet:chr-check')->expectsOutputToContain('Siap untuk PROVISIONING_DRIVER=routeros')->assertSuccessful();
    }

    public function test_l2tp_script_never_contains_placeholder_secret(): void
    {
        \App\Models\Node::all()->each->update(['ipsec_secret' => null]);
        $svc = $this->buyVpnRemote(User::factory()->create(['phone' => '0812']));
        $script = ScriptBuilder::customer($svc->fresh());
        $this->assertStringNotContainsString('IPSEC_SECRET', $script);
        $this->assertStringNotContainsString('l2tp-client add', $script);
        $this->assertStringContainsString('sstp-client add', ScriptBuilder::customer($svc->fresh(), 'sstp'));

        \App\Models\Node::all()->each->update(['ipsec_secret' => 'psk-rahasia']);
        $this->assertStringContainsString('ipsec-secret="psk-rahasia"', ScriptBuilder::customer($svc->fresh()));
    }

    public function test_customer_can_reset_vpn_password_and_chr_is_updated(): void
    {
        $user = User::factory()->create(['phone' => '0812']);
        $svc = $this->buyVpnRemote($user);
        $old = $svc->secret;

        $this->actingAs($user)->post(route('services.reset-secret', $svc))->assertRedirect(route('services.show', $svc));
        $new = $svc->fresh()->secret;
        $this->assertNotSame($old, $new);
        $secrets = $this->ros->items('/ppp/secret');
        $this->assertCount(1, $secrets);
        $this->assertSame($new, $secrets[0]['password']);
        $this->assertCount(2, $this->ros->items('/ip/firewall/nat'));

        $other = User::factory()->create();
        $this->actingAs($other)->post(route('services.reset-secret', $svc))->assertNotFound();
    }

    public function test_addon_ports_prorated_then_allocated_and_charged_on_renewal(): void
    {
        $user = User::factory()->create(['phone' => '0812']);
        $svc = $this->buyVpnRemote($user);
        $svc->update(['expires_at' => now()->addDays(15)->addHour()]);

        $this->actingAs($user)->get(route('services.show', $svc))->assertOk()->assertSee('Tambah port remote');
        $this->actingAs($user)->post(route('services.add-ports', $svc), ['qty' => 2])->assertRedirect();
        $inv = Invoice::where('type', 'addon')->firstOrFail();
        $this->assertSame(2, $inv->addon_ports);
        $this->assertSame(5000, $inv->total); // 2 port x Rp5.000 x 15/30 hari

        app(PaymentService::class)->markPaid($inv, 'manual', 'addon-1');
        $svc->refresh();
        $this->assertCount(3, $svc->remotePorts);
        $this->assertSame([20000, 20001, 20002], $svc->remotePorts->pluck('public_port')->all());
        $this->assertSame('active', $svc->status);
        $this->assertCount(3 + 1, $this->ros->items('/ip/firewall/nat')); // 3 dst-nat + 1 src-nat
        $this->assertSame(2, $svc->extraPorts());

        // perpanjangan 1 bulan: Rp8.000 + 2 port x Rp5.000
        $plan = $svc->product->plans()->where('duration_months', 1)->first();
        $this->actingAs($user)->post(route('services.renew', $svc), ['plan_id' => $plan->id])->assertRedirect();
        $renew = Invoice::where('type', 'renew')->firstOrFail();
        $this->assertSame(18000, $renew->total);
        $this->assertSame(2, $renew->addon_ports);
    }

    public function test_addon_not_available_for_trial_or_other_users(): void
    {
        $user = User::factory()->create(['phone' => '0812']);
        $svc = $this->buyVpnRemote($user);
        $this->actingAs(User::factory()->create())->post(route('services.add-ports', $svc), ['qty' => 1])->assertNotFound();

        $trial = Product::where('type', 'vpn_remote')->first()->trialPlan();
        $svc->update(['plan_id' => $trial->id]);
        $this->actingAs($user)->post(route('services.add-ports', $svc), ['qty' => 1])->assertSessionHasErrors('qty');
        $this->assertSame(0, Invoice::where('type', 'addon')->count());
    }

    public function test_trial_service_can_change_remote_target(): void
    {
        $user = User::factory()->create(['phone' => '081234567890']);
        $trial = Product::where('type', 'vpn_remote')->first()->trialPlan();
        $this->actingAs($user)->post(route('order.store', $trial), ['agree' => '1'])->assertRedirect();
        $svc = Service::firstOrFail();
        $this->assertSame('active', $svc->status);
        $port = $svc->remotePorts()->first();

        $this->actingAs($user)->get(route('services.show', $svc))->assertOk()->assertSee('Atur tujuan remote')->assertSee('IP lokal perangkat')->assertDontSee('Tambah port remote');
        $this->actingAs($user)->put(route('services.ports', $svc), ['ports' => [
            $port->id => ['label' => 'ONT', 'target_host' => '192.168.1.1', 'target_port' => 80],
        ]])->assertRedirect(route('services.show', $svc))->assertSessionHasNoErrors();
        $this->assertSame('192.168.1.1', $port->fresh()->target_host);
        $this->assertStringContainsString('to-addresses=192.168.1.1 to-ports=80', ScriptBuilder::customer($svc->fresh()));
    }

    public function test_reset_customer_removes_services_on_chr_and_allows_trial_again(): void
    {
        $user = User::factory()->create(['email' => 'uji@example.com', 'phone' => '081234567890']);
        $trial = Product::where('type', 'vpn_remote')->first()->trialPlan();
        $this->actingAs($user)->post(route('order.store', $trial), ['agree' => '1']);
        $this->assertCount(1, $this->ros->items('/ppp/secret'));

        $this->artisan('hynet:customer', ['email' => 'uji@example.com'])->expectsOutputToContain('IPsec terisi')->assertSuccessful();
        $this->artisan('hynet:customer', ['email' => 'uji@example.com', '--reset' => true])
            ->expectsConfirmation('Hapus 1 layanan dan semua invoice uji@example.com? Akun di CHR juga dihapus.', 'yes')
            ->assertSuccessful();

        $this->assertSame(0, Service::count());
        $this->assertSame(0, Invoice::count());
        $this->assertCount(0, $this->ros->items('/ppp/secret'));
        $this->assertCount(0, $this->ros->items('/ip/firewall/nat'));
        $this->actingAs($user)->post(route('order.store', $trial), ['agree' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, Service::count());
    }

    public function test_set_ipsec_command_and_env_fallback(): void
    {
        \App\Models\Node::all()->each->update(['ipsec_secret' => null]);
        $svc = $this->buyVpnRemote(User::factory()->create(['phone' => '0812']));

        config(['hynet.provisioning.ipsec_secret' => 'psk-env']);
        $this->assertStringContainsString('ipsec-secret="psk-env"', ScriptBuilder::customer($svc->fresh()));
        config(['hynet.provisioning.ipsec_secret' => null]);

        $this->artisan('hynet:set-ipsec')
            ->expectsQuestion('IPsec secret (sama dengan /interface l2tp-server server print di CHR)', 'psk-cmd')
            ->expectsQuestion('Ulangi IPsec secret', 'psk-cmd')
            ->assertSuccessful();
        $this->assertStringContainsString('ipsec-secret="psk-cmd"', ScriptBuilder::customer($svc->fresh()));
    }

    public function test_remote_target_form_with_device_and_port_presets(): void
    {
        $user = User::factory()->create(['phone' => '0812']);
        $svc = $this->buyVpnRemote($user);
        $port = $svc->remotePorts()->first();
        $put = fn (array $row) => $this->actingAs($user)->put(route('services.ports', $svc), ['ports' => [$port->id => $row]]);

        $put(['device' => 'ont', 'label' => '', 'target_host' => '', 'target_port' => '80'])->assertSessionHasErrors('ports');
        $put(['device' => 'ont', 'label' => '', 'target_host' => '192.168.1.1', 'target_port' => 'custom', 'custom_port' => '8888'])->assertSessionHasNoErrors();
        $port->refresh();
        $this->assertSame(['ONT', '192.168.1.1', 8888], [$port->label, $port->target_host, $port->target_port]);

        $put(['device' => 'router', 'label' => 'Winbox', 'target_host' => '192.168.1.1', 'target_port' => '8291'])->assertSessionHasNoErrors();
        $this->assertSame('router', $port->fresh()->target_host);
        $this->assertStringContainsString('action=redirect to-ports=8291', ScriptBuilder::customer($svc->fresh()));
    }
}
