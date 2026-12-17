<?php

return [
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
        'username_prefix' => env('VPN_USERNAME_PREFIX', 'hyn'),
        // Port remote bawaan untuk VPN Remote. target_host 'router' = router pelanggan; '' = IP diisi pelanggan.
        'default_remote_ports' => [
            ['label' => 'Winbox MikroTik', 'target_host' => 'router', 'target_port' => 8291],
            ['label' => 'Web OLT', 'target_host' => '', 'target_port' => 80],
            ['label' => 'Web ONT (HTTP)', 'target_host' => '', 'target_port' => 80],
            ['label' => 'Web ONT (HTTPS)', 'target_host' => '', 'target_port' => 443],
            ['label' => 'Web ONT (8080)', 'target_host' => '', 'target_port' => 8080],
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
