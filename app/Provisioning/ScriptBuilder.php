<?php

namespace App\Provisioning;

use App\Models\Service;

/**
 * Membuat script RouterOS:
 *  - customer(): ditempel pelanggan di router MikroTik mereka (v6 & v7)
 *  - chr(): perintah yang dijalankan di CHR Hynet (dipakai provisioner otomatis, atau ditampilkan ke admin di mode manual)
 */
class ScriptBuilder
{
    public const IFACE = 'hynet-remote';

    public static function comment(Service $s): string
    {
        return 'hynet:svc:'.$s->id;
    }

    public static function server(Service $s): string
    {
        return $s->config['server'] ?? $s->node?->public_host ?? 'vpn-jkt.hynet.my.id';
    }

    /** Hostname untuk alamat remote pelanggan, mis. remote.hynet.my.id:20001 */
    public static function remoteHost(Service $s): string
    {
        return $s->node?->remote_host ?: config('hynet.provisioning.remote_host', 'remote.hynet.my.id');
    }

    public static function ipsecSecret(Service $s): ?string
    {
        // Urutan: node layanan -> config layanan -> HYNET_IPSEC_SECRET di .env (cadangan satu CHR).
        return $s->node?->ipsec_secret ?: (($s->config['ipsec_secret'] ?? null) ?: (config('hynet.provisioning.ipsec_secret') ?: null));
    }

    public static function localAddress(Service $s): string
    {
        return $s->node?->vpn_local_address ?: '10.100.0.1';
    }

    /** Alamat akses publik per port, untuk ditampilkan ke pelanggan. */
    public static function accessList(Service $s): array
    {
        return $s->remotePorts->map(function ($p) use ($s) {
            $host = self::remoteHost($s).':'.$p->public_port;
            $isWeb = in_array($p->target_port, [80, 443, 8080, 8443], true);
            $scheme = $p->target_port === 443 || $p->target_port === 8443 ? 'https://' : 'http://';

            return [
                'label' => $p->label,
                'address' => $isWeb ? $scheme.$host : $host,
                'target' => $p->targetsRouter() ? 'Router MikroTik (port '.$p->target_port.')' : ($p->target_host ? $p->target_host.':'.$p->target_port : 'Belum diisi'),
                'ready' => $p->isConfigured(),
            ];
        })->all();
    }

    public static function customer(Service $s, string $protocol = 'l2tp'): string
    {
        $s->loadMissing('remotePorts', 'node', 'product');
        $ipsec = self::ipsecSecret($s);
        $q = fn ($v) => '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], (string) $v).'"';

        $lines = [
            '# Hynet '.$s->product->name.' - layanan #'.$s->id.' ('.$s->username.')',
            '# Tempel di New Terminal Winbox. Aman dijalankan ulang: konfigurasi hynet lama dihapus dulu.',
            '/interface l2tp-client remove [find name='.self::IFACE.']',
            '/interface sstp-client remove [find name='.self::IFACE.']',
            '/ip firewall nat remove [find comment~"^hynet"]',
        ];

        if ($protocol === 'sstp') {
            $lines[] = '/interface sstp-client add name='.self::IFACE.' connect-to='.self::server($s)
                .' user='.$q($s->username).' password='.$q($s->secret)
                .' profile=default-encryption add-default-route=no disabled=no comment="hynet"';
        } elseif (blank($ipsec)) {
            // IPsec secret belum diisi admin: jangan keluarkan placeholder yang pasti gagal.
            $lines[] = '# L2TP/IPsec belum siap (IPsec secret server belum diatur). Pakai tab SSTP dulu atau hubungi support.';
        } else {
            $lines[] = '/interface l2tp-client add name='.self::IFACE.' connect-to='.self::server($s)
                .' user='.$q($s->username).' password='.$q($s->secret)
                .' use-ipsec=yes ipsec-secret='.$q($ipsec).' allow=mschap2 add-default-route=no disabled=no comment="hynet"';
        }

        foreach ($s->remotePorts as $p) {
            if (! $p->isConfigured()) {
                continue;
            }
            $c = 'comment='.$q('hynet '.$p->label);
            if ($p->targetsRouter()) {
                $lines[] = '/ip firewall nat add chain=dstnat in-interface='.self::IFACE.' protocol=tcp dst-port='.$p->public_port
                    .' action=redirect to-ports='.$p->target_port.' '.$c;
            } else {
                $lines[] = '/ip firewall nat add chain=dstnat in-interface='.self::IFACE.' protocol=tcp dst-port='.$p->public_port
                    .' action=dst-nat to-addresses='.$p->target_host.' to-ports='.$p->target_port.' '.$c;
                $lines[] = '/ip firewall nat add chain=srcnat src-address='.self::localAddress($s).' dst-address='.$p->target_host
                    .' protocol=tcp dst-port='.$p->target_port.' action=masquerade '.$c;
            }
        }

        $lines[] = '# Alamat remote Anda:';
        foreach (self::accessList($s) as $a) {
            if ($a['ready']) {
                $lines[] = '#   '.$a['label'].': '.$a['address'];
            }
        }

        return implode("\n", array_unique($lines));
    }

    /** Perintah CHR untuk membuat akun + port forward. */
    public static function chr(Service $s): string
    {
        $s->loadMissing('remotePorts', 'node', 'product');
        $profile = config('hynet.provisioning.profiles.'.$s->product->type, 'default');
        $c = self::comment($s);
        $publicIp = $s->node?->public_ip ?: '157.15.66.253';

        $lines = [
            '# Layanan #'.$s->id.' '.$s->product->name.' - '.$s->user?->email,
            '/ppp secret remove [find comment="'.$c.'"]',
            '/ip firewall nat remove [find comment~"^'.$c.':"]',
            '/ppp secret add name="'.$s->username.'" password="'.$s->secret.'" service=any profile='.$profile
                .' remote-address='.$s->ip_address.' comment="'.$c.'"',
        ];
        foreach ($s->remotePorts as $p) {
            $lines[] = '/ip firewall nat add chain=dstnat dst-address='.$publicIp.' protocol=tcp dst-port='.$p->public_port
                .' action=dst-nat to-addresses='.$s->ip_address.' to-ports='.$p->public_port.' comment="'.$c.':'.$p->public_port.'"';
        }
        if ($s->remotePorts->isNotEmpty()) {
            $lines[] = '/ip firewall nat add chain=srcnat dst-address='.$s->ip_address.' action=src-nat to-addresses='
                .self::localAddress($s).' comment="'.$c.':snat"';
        }

        return implode("\n", $lines);
    }

    public static function chrSuspend(Service $s): string
    {
        $c = self::comment($s);

        return implode("\n", [
            '/ppp secret disable [find comment="'.$c.'"]',
            '/ppp active remove [find name="'.$s->username.'"]',
            '/ip firewall nat disable [find comment~"^'.$c.':"]',
        ]);
    }
}
