<?php

namespace Tests\Feature;

use App\Filament\Resources\Nodes\Pages\EditNode;
use App\Models\Node;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NodeAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_ipsec_secret_and_api_credentials(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        $node = Node::first();

        Livewire::test(EditNode::class, ['record' => $node->getRouteKey()])
            ->fillForm(['ipsec_secret' => 'psk-baru', 'api_username' => 'hynet-api', 'api_password' => 'pw'])
            ->call('save')
            ->assertHasNoFormErrors();

        $node->refresh();
        $this->assertSame('psk-baru', $node->ipsec_secret);
        $this->assertSame('hynet-api', $node->api_username);

        // simpan ulang dengan field kosong tidak menghapus nilai lama
        Livewire::test(EditNode::class, ['record' => $node->getRouteKey()])->call('save')->assertHasNoFormErrors();
        $this->assertSame('psk-baru', $node->fresh()->ipsec_secret);
    }
}
