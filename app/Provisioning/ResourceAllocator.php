<?php

namespace App\Provisioning;

use App\Models\Node;
use App\Models\RemotePort;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Mengalokasikan node, IP tunnel statis, dan port remote publik untuk sebuah layanan.
 * Dikunci per node (row lock) agar dua pembayaran bersamaan tidak mendapat IP/port yang sama.
 */
class ResourceAllocator
{
    public static function needsTunnel(Service $service): bool
    {
        return in_array($service->product->type, ['vpn_remote', 'vpn_speedtest', 'ip_public'], true);
    }

    public function allocate(Service $service): void
    {
        $service->loadMissing('product');
        if (! self::needsTunnel($service)) {
            return;
        }

        DB::transaction(function () use ($service) {
            $node = $service->node_id
                ? Node::whereKey($service->node_id)->lockForUpdate()->first()
                : Node::where('is_active', true)->orderBy('id')->lockForUpdate()->first();
            if (! $node) {
                throw new RuntimeException('Belum ada node aktif. Tambahkan node di panel admin.');
            }

            if (! $service->node_id) {
                $service->node_id = $node->id;
            }
            if (! $service->ip_address) {
                $service->ip_address = $this->nextTunnelIp($node);
            }
            $service->save();
            $service->setRelation('node', $node);

            if ($service->product->type === 'vpn_remote' && ! $service->remotePorts()->exists()) {
                $this->allocatePorts($service, $node);
            }
        });
    }

    private function nextTunnelIp(Node $node): string
    {
        $cidr = $node->vpn_pool_cidr ?: '10.100.0.0/16';
        [$net, $bits] = explode('/', $cidr);
        $start = ip2long($net) & (-1 << (32 - (int) $bits));
        $end = $start + (1 << (32 - (int) $bits)) - 1;

        $used = Service::where('node_id', $node->id)->whereNotNull('ip_address')->pluck('ip_address')->flip();
        $local = $node->vpn_local_address ?: long2ip($start + 1);

        for ($i = $start + 2; $i < $end; $i++) {
            $ip = long2ip($i);
            if ($ip !== $local && ! isset($used[$ip])) {
                return $ip;
            }
        }

        throw new RuntimeException("Pool IP {$cidr} di node {$node->name} sudah penuh.");
    }

    /** Tambah port remote (add-on) ke layanan yang sudah punya node. */
    public function addPorts(Service $service, int $qty): void
    {
        DB::transaction(function () use ($service, $qty) {
            $node = Node::whereKey($service->node_id)->lockForUpdate()->firstOrFail();
            $start = (int) $service->remotePorts()->max('sort') + 1;
            $slots = [];
            for ($i = 0; $i < $qty; $i++) {
                $slots[$start + $i] = ['label' => 'Port tambahan '.($start + $i), 'target_host' => '', 'target_port' => 80];
            }
            $this->allocatePorts($service, $node, $slots);
        });
    }

    private function allocatePorts(Service $service, Node $node, ?array $slots = null): void
    {
        $used = RemotePort::where('node_id', $node->id)->pluck('public_port')->flip();
        $port = $node->port_range_start ?: 20000;
        $max = $node->port_range_end ?: 59999;

        foreach ($slots ?? config('hynet.provisioning.default_remote_ports') as $i => $slot) {
            while (isset($used[$port])) {
                $port++;
            }
            if ($port > $max) {
                throw new RuntimeException("Rentang port di node {$node->name} sudah habis.");
            }
            RemotePort::create([
                'service_id' => $service->id,
                'node_id' => $node->id,
                'public_port' => $port,
                'label' => $slot['label'],
                'target_host' => $slot['target_host'] ?: null,
                'target_port' => $slot['target_port'],
                'sort' => $i,
            ]);
            $used[$port] = true;
        }
    }
}
