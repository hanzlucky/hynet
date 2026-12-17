<?php

namespace App\Provisioning;

use App\Models\Node;
use App\Models\Service;
use RouterOS\Client;
use RouterOS\Interfaces\ClientInterface;
use RouterOS\Query;

/**
 * Provisioning otomatis di MikroTik CHR lewat API-SSL (RouterOS v6 & v7).
 * - provision: PPP secret + IP tunnel statis + dst-nat port remote
 * - suspend (isolir): secret disable, sesi diputus, NAT disable
 * - unsuspend: kebalikannya
 * - terminate: hapus semua
 * Semua objek diberi comment "hynet:svc:<id>" sehingga mudah dilacak dan idempotent.
 * Aktif hanya jika PROVISIONING_DRIVER=routeros.
 */
class RouterOsProvisioner implements Provisioner
{
    public function __construct(private ?ClientInterface $client = null) {}

    private function client(Node $node): ClientInterface
    {
        return $this->client ??= new Client([
            'host' => $node->api_host,
            'user' => $node->api_username,
            'pass' => $node->api_password,
            'port' => $node->api_port,
            'ssl' => $node->api_tls,
            // Sertifikat API-SSL CHR umumnya self-signed; akses API dibatasi ke IP CT lewat /ip service address.
            'ssl_options' => ['verify_peer' => false, 'verify_peer_name' => false],
            'timeout' => 10,
        ]);
    }

    /**
     * Uji koneksi API ke CHR tanpa mengubah apa pun (hanya print).
     * Mengembalikan identity, versi, dan status prasyarat dari setup-hynet.rsc.
     */
    public function check(Node $node): array
    {
        $c = $this->client($node);
        $identity = $c->query(new Query('/system/identity/print'))->read()[0]['name'] ?? '?';
        $version = $c->query(new Query('/system/resource/print'))->read()[0]['version'] ?? '?';
        $profiles = array_column($c->query(new Query('/ppp/profile/print'))->read(), 'name');

        $checks = [];
        foreach (['vpn_remote', 'vpn_speedtest'] as $type) {
            $name = config('hynet.provisioning.profiles.'.$type);
            $checks['PPP profile '.$name] = in_array($name, $profiles, true);
        }
        $checks['IPsec secret L2TP diisi di admin > Node'] = filled($node->ipsec_secret);

        return ['identity' => $identity, 'version' => $version, 'checks' => $checks];
    }

    private function find(ClientInterface $c, string $path, callable $filter): array
    {
        return array_values(array_filter($c->query(new Query($path.'/print'))->read(), $filter));
    }

    private function natRules(ClientInterface $c, Service $s): array
    {
        $prefix = ScriptBuilder::comment($s).':';

        return $this->find($c, '/ip/firewall/nat', fn ($r) => str_starts_with($r['comment'] ?? '', $prefix));
    }

    private function secrets(ClientInterface $c, Service $s): array
    {
        $comment = ScriptBuilder::comment($s);

        return $this->find($c, '/ppp/secret', fn ($r) => ($r['comment'] ?? '') === $comment || ($r['name'] ?? '') === $s->username);
    }

    public function provision(Service $service): void
    {
        $service->loadMissing('product');
        if (! ResourceAllocator::needsTunnel($service)) {
            (new ManualProvisioner)->provision($service); // GenieACS disiapkan terpisah

            return;
        }

        Credentials::ensure($service);
        app(ResourceAllocator::class)->allocate($service);
        $service->refresh()->load('node', 'remotePorts', 'product');
        $node = $service->node;
        $c = $this->client($node);
        $comment = ScriptBuilder::comment($service);

        // Bersihkan sisa lama (idempotent)
        foreach ($this->secrets($c, $service) as $r) {
            $c->query((new Query('/ppp/secret/remove'))->equal('.id', $r['.id']))->read();
        }
        foreach ($this->natRules($c, $service) as $r) {
            $c->query((new Query('/ip/firewall/nat/remove'))->equal('.id', $r['.id']))->read();
        }

        $c->query((new Query('/ppp/secret/add'))
            ->equal('name', $service->username)
            ->equal('password', $service->secret)
            ->equal('service', 'any')
            ->equal('profile', config('hynet.provisioning.profiles.'.$service->product->type, 'default'))
            ->equal('remote-address', $service->ip_address)
            ->equal('comment', $comment))->read();

        foreach ($service->remotePorts as $p) {
            $c->query((new Query('/ip/firewall/nat/add'))
                ->equal('chain', 'dstnat')
                ->equal('dst-address', $node->public_ip ?: '157.15.66.253')
                ->equal('protocol', 'tcp')
                ->equal('dst-port', (string) $p->public_port)
                ->equal('action', 'dst-nat')
                ->equal('to-addresses', $service->ip_address)
                ->equal('to-ports', (string) $p->public_port)
                ->equal('comment', $comment.':'.$p->public_port))->read();
        }

        // Balasan dari router pelanggan harus kembali lewat tunnel: trafik dari internet ke IP tunnel
        // pelanggan disamarkan sebagai IP CHR di sisi tunnel. Per layanan, jadi tidak bergantung pada pool.
        if ($service->remotePorts->isNotEmpty()) {
            $c->query((new Query('/ip/firewall/nat/add'))
                ->equal('chain', 'srcnat')
                ->equal('dst-address', $service->ip_address)
                ->equal('action', 'src-nat')
                ->equal('to-addresses', ScriptBuilder::localAddress($service))
                ->equal('comment', $comment.':snat'))->read();
        }

        $service->update(['status' => 'active', 'provisioning_status' => 'done', 'provisioning_error' => null]);
    }

    private function setEnabled(Service $service, bool $enabled): void
    {
        $c = $this->client($service->node ?? Node::findOrFail($service->node_id));
        $flag = $enabled ? 'no' : 'yes';

        foreach ($this->secrets($c, $service) as $r) {
            $c->query((new Query('/ppp/secret/set'))->equal('.id', $r['.id'])->equal('disabled', $flag))->read();
        }
        foreach ($this->natRules($c, $service) as $r) {
            $c->query((new Query('/ip/firewall/nat/set'))->equal('.id', $r['.id'])->equal('disabled', $flag))->read();
        }
        if (! $enabled) {
            foreach ($this->find($c, '/ppp/active', fn ($r) => ($r['name'] ?? '') === $service->username) as $r) {
                $c->query((new Query('/ppp/active/remove'))->equal('.id', $r['.id']))->read();
            }
        }
    }

    public function suspend(Service $service): void
    {
        $this->setEnabled($service, false);
        $service->update(['status' => 'suspended', 'suspended_at' => now()]);
    }

    public function unsuspend(Service $service): void
    {
        $this->setEnabled($service, true);
        $service->update(['status' => 'active', 'suspended_at' => null]);
    }

    public function terminate(Service $service): void
    {
        $c = $this->client($service->node ?? Node::findOrFail($service->node_id));
        foreach ($this->secrets($c, $service) as $r) {
            $c->query((new Query('/ppp/secret/remove'))->equal('.id', $r['.id']))->read();
        }
        foreach ($this->natRules($c, $service) as $r) {
            $c->query((new Query('/ip/firewall/nat/remove'))->equal('.id', $r['.id']))->read();
        }
        foreach ($this->find($c, '/ppp/active', fn ($r) => ($r['name'] ?? '') === $service->username) as $r) {
            $c->query((new Query('/ppp/active/remove'))->equal('.id', $r['.id']))->read();
        }
        $service->remotePorts()->delete();
        $service->ipAddress?->update(['service_id' => null]);
        $service->update(['status' => 'terminated']);
    }
}
