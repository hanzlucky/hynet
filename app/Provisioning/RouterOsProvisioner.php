<?php

namespace App\Provisioning;

use App\Models\Node;
use App\Models\Service;
use RouterOS\Client;
use RouterOS\Query;

/**
 * Provisioning PPP (L2TP/SSTP) di MikroTik CHR lewat API-SSL.
 * Aktif hanya jika PROVISIONING_DRIVER=routeros. Belum dipakai sebelum disetujui.
 * User API di CHR harus group terbatas: read, write, api (tanpa policy/ssh/ftp/winbox).
 */
class RouterOsProvisioner implements Provisioner
{
    private function client(Node $node): Client
    {
        return new Client([
            'host' => $node->api_host,
            'user' => $node->api_username,
            'pass' => $node->api_password,
            'port' => $node->api_port,
            'ssl' => $node->api_tls,
            'ssl_options' => ['verify_peer' => false, 'verify_peer_name' => false], // sertifikat self-signed CHR; batasi via firewall
            'timeout' => 10,
        ]);
    }

    private function node(Service $service): Node
    {
        if (! $service->node) {
            $node = Node::where('is_active', true)->orderBy('id')->firstOrFail();
            $service->update(['node_id' => $node->id]);
            $service->setRelation('node', $node);
        }

        return $service->node;
    }

    private function secretId(Client $c, string $username): ?string
    {
        $rows = $c->query((new Query('/ppp/secret/print'))->where('name', $username))->read();

        return $rows[0]['.id'] ?? null;
    }

    public function provision(Service $service): void
    {
        if ($service->product->type === 'genieacs') {
            (new ManualProvisioner)->provision($service); // ACS disiapkan terpisah

            return;
        }

        Credentials::ensure($service);
        $node = $this->node($service);
        $c = $this->client($node);
        $profile = config('hynet.provisioning.profiles.'.$service->product->type, 'default');

        $q = $this->secretId($c, $service->username)
            ? (new Query('/ppp/secret/set'))->equal('.id', $this->secretId($c, $service->username))
            : (new Query('/ppp/secret/add'))->equal('name', $service->username);

        $q->equal('password', $service->secret)
            ->equal('service', 'any')
            ->equal('profile', $profile)
            ->equal('disabled', 'no')
            ->equal('comment', 'hynet:service:'.$service->id);

        if ($service->ip_address) {
            $q->equal('remote-address', $service->ip_address);
        }

        $c->query($q)->read();

        $service->update([
            'status' => 'active',
            'provisioning_status' => 'done',
            'provisioning_error' => null,
            'config' => array_merge($service->config ?? [], [
                'server' => $node->public_host,
                'protocols' => ['L2TP/IPsec', 'SSTP'],
            ]),
        ]);
    }

    private function setDisabled(Service $service, bool $disabled): void
    {
        $c = $this->client($this->node($service));
        if ($id = $this->secretId($c, $service->username)) {
            $c->query((new Query('/ppp/secret/set'))->equal('.id', $id)->equal('disabled', $disabled ? 'yes' : 'no'))->read();
        }
        if ($disabled) {
            foreach ($c->query((new Query('/ppp/active/print'))->where('name', $service->username))->read() as $row) {
                $c->query((new Query('/ppp/active/remove'))->equal('.id', $row['.id']))->read();
            }
        }
    }

    public function suspend(Service $service): void
    {
        $this->setDisabled($service, true);
        $service->update(['status' => 'suspended', 'suspended_at' => now()]);
    }

    public function unsuspend(Service $service): void
    {
        $this->setDisabled($service, false);
        $service->update(['status' => 'active', 'suspended_at' => null]);
    }

    public function terminate(Service $service): void
    {
        $c = $this->client($this->node($service));
        if ($id = $this->secretId($c, $service->username)) {
            $c->query((new Query('/ppp/secret/remove'))->equal('.id', $id))->read();
        }
        $service->ipAddress?->update(['service_id' => null]);
        $service->update(['status' => 'terminated']);
    }
}
