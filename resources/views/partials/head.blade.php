<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('hynet.brand') }} · Network & Cloud Services</title>
<meta name="description" content="{{ $description ?? 'Hynet: VPN Remote MikroTik, VPN Speedtest, IP Public, dan GenieACS Cloud untuk ISP, teknisi jaringan, dan NOC di Indonesia.' }}">
<meta name="theme-color" content="#1d60f2">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<script>
    (function () {
        const t = localStorage.getItem('theme');
        if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
