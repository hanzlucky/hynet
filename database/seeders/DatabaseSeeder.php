<?php

namespace Database\Seeders;

use App\Models\Node;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal produk & paket. HARGA ADALAH CONTOH: ubah dari panel admin (/admin).
     * Aman dijalankan berulang (updateOrCreate).
     */
    public function run(): void
    {
        $catalog = [
            [
                'slug' => 'vpn-remote', 'name' => 'VPN Remote', 'type' => 'vpn_remote', 'icon' => 'remote', 'sort_order' => 1,
                'tagline' => 'Remote MikroTik, OLT, ONU, dan perangkat jaringan dari mana saja.',
                'description' => 'Hubungkan router pelanggan ke node Hynet lewat L2TP/IPsec atau SSTP, lalu akses Winbox, web OLT, atau perangkat lain melalui port remote khusus untuk akun Anda.',
                'features' => ['L2TP/IPsec dan SSTP', 'IP tunnel statis per akun', '5 port remote: Winbox, web OLT, web ONT', 'Script siap tempel ke MikroTik', 'Cocok untuk MikroTik RouterOS v6 dan v7', 'Akun terisolasi antar pelanggan'],
                'prices' => [1 => 25000, 3 => 70000, 6 => 135000, 12 => 250000],
                'specs' => ['Protokol' => 'L2TP/IPsec, SSTP', 'Port remote' => '5 port (Winbox, OLT, ONT)'],
            ],
            [
                'slug' => 'vpn-speedtest', 'name' => 'VPN Speedtest', 'type' => 'vpn_speedtest', 'icon' => 'gauge', 'sort_order' => 2,
                'tagline' => 'Jalur khusus untuk pengujian koneksi dan kualitas jaringan.',
                'description' => 'Akun VPN terpisah untuk menguji bandwidth dan latensi melalui node Jakarta, berguna untuk troubleshooting dan validasi jaringan pelanggan.',
                'features' => ['Akun tersendiri per pelanggan', 'Node Jakarta', 'Batas bandwidth sesuai paket'],
                'prices' => [1 => 20000, 3 => 55000, 6 => 105000, 12 => 200000],
                'specs' => ['Bandwidth' => 'hingga 50 Mbps'],
            ],
            [
                'slug' => 'ip-public', 'name' => 'IP Public', 'type' => 'ip_public', 'icon' => 'globe', 'sort_order' => 3,
                'tagline' => 'IP publik statis untuk server, monitoring, dan remote access.',
                'description' => 'Satu alamat IPv4 publik statis yang di-route ke router Anda melalui tunnel VPN. Ideal untuk server, NVR/CCTV, monitoring, dan layanan yang perlu diakses dari internet.',
                'features' => ['1 IPv4 publik statis', 'Dikirim melalui tunnel VPN', 'Alokasi otomatis', 'Bisa diperpanjang tanpa ganti IP'],
                'prices' => [1 => 75000, 3 => 210000, 6 => 400000, 12 => 750000],
                'specs' => ['Alamat' => '1 IPv4 /32'],
            ],
            [
                'slug' => 'genieacs-cloud', 'name' => 'GenieACS Cloud', 'type' => 'genieacs', 'icon' => 'cpu', 'sort_order' => 4,
                'tagline' => 'Server ACS TR-069 terkelola untuk ONT dan CPE pelanggan ISP.',
                'description' => 'Instance GenieACS terisolasi per pelanggan, siap pakai untuk memantau, mengonfigurasi, dan memperbarui firmware ONT/CPE tanpa repot mengelola server sendiri.',
                'features' => ['Instance terisolasi per pelanggan', 'Panel GenieACS UI', 'Backup data berkala', 'Subdomain khusus'],
                'prices' => [1 => 150000, 3 => 420000, 6 => 800000, 12 => 1500000],
                'specs' => ['Perangkat' => 'hingga 500 CPE'],
            ],
        ];

        foreach ($catalog as $item) {
            $prices = $item['prices'];
            $specs = $item['specs'];
            unset($item['prices'], $item['specs']);
            $product = Product::updateOrCreate(['slug' => $item['slug']], $item);
            foreach ($prices as $months => $price) {
                $product->plans()->updateOrCreate(['duration_months' => $months], [
                    'name' => $product->name.' '.$months.' Bulan',
                    'price' => $price,
                    'original_price' => $months > 1 ? $prices[1] * $months : null,
                    'specs' => $specs,
                ]);
            }
        }

        // Node default. Hanya mengisi kolom yang masih kosong supaya editan admin tidak tertimpa.
        $defaults = [
            'location' => 'Jakarta',
            'public_host' => 'vpn-jkt.hynet.my.id',
            'public_ip' => '157.15.66.253',
            'api_host' => '10.66.15.1',
            'api_port' => 8729,
            'routeros_version' => '6.49',
            'vpn_pool_cidr' => '10.100.0.0/16',
            'vpn_local_address' => '10.100.0.1',
            'is_active' => true,
        ];
        $node = Node::firstOrCreate(['name' => 'JKT-01'], $defaults);
        foreach ($defaults as $k => $v) {
            if ($node->{$k} === null) {
                $node->{$k} = $v;
            }
        }
        $node->save();
    }
}
