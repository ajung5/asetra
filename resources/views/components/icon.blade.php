@props(['name' => 'box'])
@php
    $paths = [
        'box' => 'm12 3 9 5-9 5-9-5 9-5ZM3 8v9l9 5 9-5V8M12 13v9M7.5 5.5l9 5',
        'grid' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'file' => 'M5 3h10l4 4v14H5zM15 3v5h4M8 12h8M8 16h5',
        'users' =>
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M20 21v-2a4 4 0 0 0-3-3.9M16 3a4 4 0 0 1 0 8',
        'shield' => 'M12 3 3 7v5c0 5 9 10 9 10s9-5 9-10V7l-9-4Zm-4 9 3 3 5-6',
        'logout' => 'M9 4H3v16h6M10 12h11m-4-4 4 4-4 4',
        'plus' => 'M12 5v14M5 12h14',
        'download' => 'M12 3v12m-4-4 4 4 4-4M4 16v5h16v-5',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Zm13 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
        'arrow-left' => 'M20 12H4m7-7-7 7 7 7',
        'external' => 'M14 3h7v7M21 3l-9 9M10 3H3v18h18v-7',
        'edit' => 'm16 3 5 5-12 12H4v-5L16 3ZM13 6l5 5',
        'qr' => 'M3 3h6v6H3zM15 3h6v6h-6zM3 15h6v6H3zM15 15h2v2h-2zM19 15h2v6h-6v-2',
        'laptop' => 'M5 4h14v12H5zM2 20h20l-3-4H5z',
        'monitor' => 'M3 4h18v13H3zM8 21h8M12 17v4',
        'printer' => 'M6 9V3h12v6M6 18H3V9h18v9h-3M6 14h12v7H6z',
        'server' => 'M4 3h16v7H4zM4 14h16v7H4zM7 6h1M7 17h1',
        'chair' => 'M6 11V3h12v8M4 11h16v6H4zM6 17v4M18 17v4',
        'radio' => 'M6 7h12v14H6zM9 3v4M9 11h6M9 15h1M14 15h1',
        'car' => 'M3 12 6 5h12l3 7v7H3zM3 12h18M6 16h1M17 16h1',
        'building' => 'M4 21V3h13v18M2 21h20M8 7h2M8 11h2M8 15h2M13 7h1M13 11h1M13 15h1M17 10h4v11',
        'check' => 'm5 12 4 4L19 6',
        'history' => 'M3 11a9 9 0 1 1 2.5 7M3 4v7h7M12 7v5l3 2',
        'search' => 'm21 21-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"
    data-icon="{{ array_key_exists($name, $paths) ? $name : 'box' }}" {{ $attributes->class(['app-icon']) }}>
    <path d="{{ $paths[$name] ?? $paths['box'] }}" />
</svg>
