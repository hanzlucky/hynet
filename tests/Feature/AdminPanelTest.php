<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        foreach (['', '/products', '/products/vpn-remote/edit', '/plans', '/plans/1/edit', '/users', '/services', '/invoices', '/payment-events', '/nodes', '/nodes/1/edit', '/ip-addresses', '/coupons', '/coupons/create', '/tickets', '/audit-logs'] as $path) {
            $this->actingAs($admin)->get('/admin'.$path)->assertOk();
        }
    }
}
