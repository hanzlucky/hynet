<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Node;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Katalog produk & harga. Menjalankan seeder ini MENIMPA harga paket bawaan
     * (harga yang diubah lewat admin ikut kembali ke nilai di file ini).
     */
    public function run(): void
    {
        // Harga per Des 2026: di bawah harga kompetitor untuk durasi yang sama. Ubah kapan saja di /admin.
        // 'list' = harga normal per bulan untuk menghitung coret/hemat.
        $catalog = [
            [
                'slug' => 'vpn-remote', 'name' => 'VPN Remote', 'type' => 'vpn_remote', 'icon' => 'remote', 'sort_order' => 1,
                'addon_port_price' => 5000, // port tambahan per port per bulan
                'tagline' => 'Remote MikroTik, OLT, dan ONT pelanggan dari mana saja. Mulai Rp6 ribuan/bulan.',
                'description' => 'Hubungkan router ke node Hynet Jakarta lewat L2TP/IPsec atau SSTP, lalu akses Winbox, web OLT, dan web ONT melalui port remote khusus. Akun dibuat otomatis setelah bayar dan script tinggal ditempel ke MikroTik.',
                'features' => ['1 port remote: Winbox 8291, OLT, atau ONT (tujuan bisa diganti)', 'Akun langsung jadi, tanpa tunggu admin', 'Script siap tempel, RouterOS v6 & v7', 'L2TP/IPsec dan SSTP', 'IP tunnel statis per akun', 'Akun terisolasi antar pelanggan', 'Trial gratis 3 hari'],
                'prices' => [1 => 8000, 3 => 22000, 6 => 42000, 12 => 75000], 'list' => 10000,
                'specs' => ['Port remote' => '1 port per langganan', 'Protokol' => 'L2TP/IPsec, SSTP'],
                'trial_days' => 3,
            ],
            [
                'slug' => 'vpn-speedtest', 'name' => 'VPN Speedtest', 'type' => 'vpn_speedtest', 'icon' => 'gauge', 'sort_order' => 2,
                'tagline' => 'Jalur khusus untuk speedtest dan uji kualitas jaringan dari node Jakarta.',
                'description' => 'Akun VPN terpisah untuk menguji bandwidth dan latensi melalui node Jakarta. Berguna untuk troubleshooting, validasi link pelanggan, dan pembanding kualitas upstream.',
                'features' => ['Akun tersendiri per pelanggan', 'Node Jakarta', 'Akun langsung jadi', 'Script siap tempel'],
                'prices' => [1 => 8000, 3 => 22000, 6 => 42000, 12 => 75000], 'list' => 10000,
                'specs' => ['Lokasi' => 'Jakarta'],
            ],
            [
                'slug' => 'ip-public', 'name' => 'IP Public', 'type' => 'ip_public', 'icon' => 'globe', 'sort_order' => 3,
                'tagline' => 'IPv4 publik statis untuk server, CCTV, monitoring, dan remote access.',
                'description' => 'Satu alamat IPv4 publik statis yang di-route ke router Anda melalui tunnel VPN. Cocok untuk server, NVR/CCTV, monitoring, dan layanan yang perlu diakses langsung dari internet.',
                'features' => ['1 IPv4 publik statis /32', 'Dikirim melalui tunnel VPN', 'IP tetap saat diperpanjang', 'Bisa untuk server, CCTV, game, monitoring'],
                'prices' => [1 => 45000, 3 => 129000, 6 => 249000, 12 => 475000], 'list' => 100000,
                'specs' => ['Alamat' => '1 IPv4 statis'],
            ],
            [
                'slug' => 'genieacs-cloud', 'name' => 'GenieACS Cloud', 'type' => 'genieacs', 'icon' => 'cpu', 'sort_order' => 4,
                'tagline' => 'Server ACS TR-069 siap pakai untuk kelola ONT/CPE pelanggan ISP.',
                'description' => 'Instance GenieACS terisolasi per pelanggan untuk memantau, mengonfigurasi, ganti SSID/password WiFi, dan update firmware ONT/CPE tanpa repot mengelola server sendiri.',
                'features' => ['Instance terisolasi per pelanggan', 'Panel GenieACS UI', 'Subdomain khusus', 'Backup data berkala', 'Bantuan setup TR-069 ONT'],
                'prices' => [1 => 49000, 3 => 139000, 6 => 269000, 12 => 499000], 'list' => 75000,
                'specs' => ['Perangkat' => 'hingga 500 CPE'],
            ],
        ];

        foreach ($catalog as $item) {
            $prices = $item['prices'];
            $specs = $item['specs'];
            $list = $item['list'];
            $trialDays = $item['trial_days'] ?? null;
            unset($item['prices'], $item['specs'], $item['list'], $item['trial_days']);
            $product = Product::updateOrCreate(['slug' => $item['slug']], $item);
            foreach ($prices as $months => $price) {
                $product->plans()->updateOrCreate(['duration_months' => $months, 'is_trial' => false], [
                    'name' => $product->name.' '.$months.' Bulan',
                    'price' => $price,
                    'original_price' => $list * $months > $price ? $list * $months : null,
                    'badge' => match ($months) { 12 => 'Paling hemat', 3 => 'Populer', default => null },
                    'specs' => $specs,
                ]);
            }
            if ($trialDays) {
                $product->plans()->updateOrCreate(['is_trial' => true], [
                    'name' => 'Trial '.$product->name.' '.$trialDays.' Hari',
                    'duration_months' => 0,
                    'duration_days' => $trialDays,
                    'price' => 0,
                    'specs' => $specs,
                ]);
            }
        }

        // Kupon sambutan pelanggan baru (ubah/nonaktifkan di admin > Kupon)
        Coupon::firstOrCreate(['code' => 'HYNETBARU'], ['type' => 'percent', 'value' => 10, 'max_uses' => 200, 'min_amount' => 20000, 'is_active' => true]);

        // Node default. Hanya mengisi kolom yang masih kosong supaya editan admin tidak tertimpa.
        $defaults = [
            'location' => 'Jakarta',
            'public_host' => 'vpn-jkt.hynet.my.id',
            'remote_host' => 'remote.hynet.my.id',
            'public_ip' => '157.15.66.253',
            'api_host' => '10.66.15.1',
            'api_port' => 8729,
            'routeros_version' => '6.49',
            'vpn_pool_cidr' => '10.100.0.0/16',
            'vpn_local_address' => '10.100.0.1',
            'is_active' => true,
        ];
        // Jangan membuat node kedua bila admin sudah mengganti nama node pertama.
        $node = Node::orderBy('id')->first() ?? Node::create(['name' => 'JKT-01'] + $defaults);
        foreach ($defaults as $k => $v) {
            if ($node->{$k} === null) {
                $node->{$k} = $v;
            }
        }
        $node->save();
    }
}
