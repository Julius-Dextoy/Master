@props(['name'])
@php
    $paths = [
        'dashboard' => '<path d="M4 20v-9M10 20V4M16 20v-8M22 20v-5"/>',
        'record' => '<rect x="2.5" y="4.5" width="19" height="15" rx="2"/>',
        'loan' => '<circle cx="12" cy="12" r="9.5"/><path d="M15 8.8c-.6-.9-1.700-1.300-3-1.300-1.700 0-3 .8-3 2.200 0 3 6.200 1.500 6.200 4.600 0 1.400-1.400 2.200-3.200 2.200-1.500 0-2.700-.6-3.200-1.600M12 5.500v13"/>',
        'transaction' => '<path d="M5 2.500h10l4 4v15H5zM8.500 12.500h7M8.500 16.500h7"/>',
        'reports' => '<path d="M3 21h18M4.500 16l5-5.500 4 3L20 5"/>',
        'archive' => '<path d="M2 4h20v5H2zM4 9v11h16V9M9.500 13h5"/>',
        'user' => '<circle cx="12" cy="7.500" r="4.200"/><path d="M3.500 21.500c0-5 3.500-7.500 8.500-7.500s8.500 2.500 8.500 7.500"/>',
        'role' => '<circle cx="6.500" cy="12" r="4"/><path d="M10.500 12H22M18 12v4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="9" stroke-width="3" stroke-dasharray="3.530 3.530"/>',
        'sms' => '<rect x="1.500" y="4.500" width="21" height="15" rx="1"/><path d="m2.500 6 9.500 7.500L21.500 6"/>',
        'bell' => '<path d="M4 18h16l-1.800-2.500V10a6.200 6.200 0 0 0-12.400 0v5.500zM10.500 21.500h3"/>',
        'eye' => '<path d="M1 12c3-5 6.500-7 11-7s8 2 11 7c-3 5-6.500 7-11 7s-8-2-11-7z"/><circle cx="12" cy="12" r="2.600" fill="currentColor"/>',
        'check' => '<path d="m3 13 6 6L21 5"/>',
        'x' => '<path d="m4 4 16 16M20 4 4 20"/>',
        'upload' => '<path d="M12 16V4M6 9.500 12 3.500l6 6M3.500 21h17"/>',
        'pencil' => '<path d="m4 20 1-4.500L16.500 4l3.500 3.500L8.500 19zM14 6.500l3.500 3.500"/>',
        'trash' => '<path d="M3.500 6h17M9 6V3h6v3M5.500 6l1.200 15h10.600L18.500 6"/>',
        'chevron' => '<path d="m5 8.500 7 7 7-7"/>',
        'search' => '<circle cx="10" cy="10" r="6.500"/><path d="m15 15 6.500 6.500"/>',
        'restore' => '<path d="M4 4v6h6M4.500 10a8.500 8.500 0 1 1-1 4"/>',
        'receipt' => '<path d="M5 2.500h14v19l-3.500-2.500-3.500 2.500L8.500 19 5 21.500zM8.500 8h7M8.500 12h7"/>',
        'peso' => '<circle cx="12" cy="12" r="10"/><path d="M9.500 17.500v-11H13a2.800 2.800 0 0 1 0 5.600H9.500M7.500 8.500h9M7.500 10.500h9"/>',
        'summary' => '<rect x="3.500" y="2.500" width="17" height="19" rx="1.500"/><path d="M7.500 7.500h9M7.500 12h9M7.500 16.500h5"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6.500l4 2"/>',
        'save' => '<path d="M3.500 3.500h14l3 3v14h-17zM7.500 3.500v5h8v-5M7 20.500v-7h10v7"/>',
        'lock' => '<rect x="4" y="10.500" width="16" height="12" rx="1.500" fill="currentColor"/><path d="M7.500 10.500V7a4.500 4.500 0 0 1 9 0v3.500"/><path d="M12 15v3.500" stroke="#fff"/>',
        'person-circle' => '<circle cx="12" cy="12" r="10.500"/><path d="M5 18c2.500-1 5-1.500 5-3.500-1.500-1.500-2-3-2-5.500 0-2.500 1.500-4 4-4s4 1.500 4 4c0 2.500-.5 4-2 5.500 0 2 2.500 2.500 5 3.500"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'lk-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.200" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
