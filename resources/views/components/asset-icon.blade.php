@props(['asset'])
@php
    $label = mb_strtolower($asset->name . ' ' . $asset->category);
    $icon = match (true) {
        str_contains($label, 'laptop'), str_contains($label, 'notebook') => 'laptop',
        str_contains($label, 'printer') => 'printer',
        str_contains($label, 'monitor'), str_contains($label, 'pc '), str_contains($label, 'komputer') => 'monitor',
        str_contains($label, 'router'),
        str_contains($label, 'switch'),
        str_contains($label, 'server'),
        str_contains($label, 'jaringan')
            => 'server',
        str_contains($label, 'kursi'), str_contains($label, 'furnitur') => 'chair',
        str_contains($label, 'handy'), str_contains($label, 'komunikasi') => 'radio',
        str_contains($label, 'kendaraan'), str_contains($label, 'mobil') => 'car',
        default => 'box',
    };
@endphp
<span {{ $attributes->class(['asset-icon']) }}><x-icon :name="$icon" /></span>
