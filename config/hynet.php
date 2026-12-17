<?php

return [
    // Poin jualan di kartu paket per tipe produk. Ubah sesuai promo.
    'plan_highlights' => [
        'vpn_remote' => ['Remote Winbox/OLT/ONT dari mana saja', 'Akun langsung jadi, script tinggal tempel', 'Support teknisi via WhatsApp'],
        'vpn_speedtest' => ['Uji kecepatan & latensi dari node Jakarta', 'Akun langsung jadi, script tinggal tempel', 'Support teknisi via WhatsApp'],
        'ip_public' => ['IP statis dedicated, khusus untuk Anda', 'Cocok untuk server, CCTV, dan remote', 'Support teknisi via WhatsApp'],
        'genieacs' => ['Kelola ONT pelanggan dari satu dashboard', 'Tanpa repot urus server sendiri', 'Dibantu setup TR-069 ONT'],
        'default' => ['Support teknisi via WhatsApp'],
    ],
    'brand' => env('HYNET_BRAND', 'Hynet'),
    'support_email' => env('HYNET_SUPPORT_EMAIL', 'support@hynet.my.id'),
    'support_whatsapp' => env('HYNET_SUPPORT_WHATSAPP'), // contoh: 62812xxxx

    'payment' => [
        // midtrans | lynk | manual
        'default' => env('PAYMENT_GATEWAY', 'midtrans'),
        'invoice_ttl_minutes' => (int) env('INVOICE_TTL_MINUTES', 30),

        'midtrans' => [
            'server_key' => env('MIDTRANS_SERVER_KEY'),
            'client_key' => env('MIDTRANS_CLIENT_KEY'),
            'is_production' => (bool) env('MIDTRANS_PRODUCTION', false),
            'qris_acquirer' => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),
        ],

        'lynk' => [
            'merchant_key' => env('LYNK_MERCHANT_KEY'),
            'replay_window_seconds' => 600,
        ],
    ],

    'provisioning' => [
        // manual = admin mengisi konfigurasi; routeros = otomatis ke CHR via API-SSL
        'driver' => env('PROVISIONING_DRIVER', 'manual'),
        // Hostname default alamat remote pelanggan (bisa diubah per node di admin)
        'remote_host' => env('HYNET_REMOTE_HOST', 'remote.hynet.my.id'),
        // Batas total port remote per layanan (bawaan + add-on)
        'max_remote_ports' => (int) env('MAX_REMOTE_PORTS', 10),
        // Cadangan IPsec secret L2TP bila node belum diisi di admin. Lebih aman isi lewat: artisan hynet:set-ipsec
        'ipsec_secret' => env('HYNET_IPSEC_SECRET'),
        'username_prefix' => env('VPN_USERNAME_PREFIX', 'hyn'),
        // Port remote bawaan untuk VPN Remote. target_host 'router' = router pelanggan; '' = IP diisi pelanggan.
        'default_remote_ports' => [
            // 1 port remote per langganan. Pelanggan bisa mengganti tujuannya (Winbox/OLT/ONT) di halaman layanan.
            ['label' => 'Winbox MikroTik', 'target_host' => 'router', 'target_port' => 8291],
        ],
        'profiles' => [ // nama PPP profile di CHR per tipe produk
            'vpn_remote' => env('ROS_PROFILE_REMOTE', 'hynet-remote'),
            'vpn_speedtest' => env('ROS_PROFILE_SPEEDTEST', 'hynet-speedtest'),
            'ip_public' => env('ROS_PROFILE_IPPUBLIC', 'hynet-ippublic'),
        ],
    ],

    'lifecycle' => [
        'reminder_days' => [7, 3, 1],
        'grace_days' => (int) env('SERVICE_GRACE_DAYS', 1),        // hari setelah expired sebelum suspend
        'terminate_after_days' => (int) env('SERVICE_TERMINATE_DAYS', 14), // hari setelah suspend sebelum dihapus
    ],
];
