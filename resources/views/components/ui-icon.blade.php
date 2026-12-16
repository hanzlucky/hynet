@props(['name', 'class' => 'h-5 w-5'])
@php
$paths = [
    'shield' => 'M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z',
    'bolt' => 'M13 2L4 14h7l-1 8 9-12h-7l1-8z',
    'globe' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 010 18M12 3a15 15 0 000 18',
    'server' => 'M4 5h16v6H4zM4 13h16v6H4zM8 8h.01M8 16h.01',
    'remote' => 'M4 6h16v10H4zM8 20h8M12 16v4',
    'gauge' => 'M12 14l4-4M3.5 17a9 9 0 1117 0',
    'cpu' => 'M7 7h10v10H7zM9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4',
    'check' => 'M5 13l4 4L19 7',
    'clock' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 3',
    'home' => 'M3 11l9-8 9 8M5 10v10h14V10',
    'list' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
    'receipt' => 'M6 2h12v20l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6M9 15h4',
    'chat' => 'M21 12a8 8 0 01-11.6 7.1L3 21l1.9-6.4A8 8 0 1121 12z',
    'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
    'book' => 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 19V5',
    'sun' => 'M12 17a5 5 0 100-10 5 5 0 000 10zM12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4',
    'moon' => 'M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z',
    'menu' => 'M4 6h16M4 12h16M4 18h16',
    'logout' => 'M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3',
    'arrow' => 'M5 12h14M13 5l7 7-7 7',
    'bell' => 'M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0',
    'qr' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM18 18h3v3h-3z',
    'mail' => 'M4 4h16v16H4zM4 6l8 7 8-7',
    'whatsapp' => 'M3 21l1.7-5A9 9 0 1112 21a9 9 0 01-4.5-1.2z',
];
@endphp
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? '' }}"/></svg>
