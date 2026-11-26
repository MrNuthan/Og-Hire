@props([
    'variant' => 'neutral',
])

@php
    $variantClass = match($variant) {
        'good', 'success', 'A' => 'good',
        'warn', 'warning', 'B' => 'warn',
        'bad', 'error', 'due'  => 'bad',
        'info'                 => 'info',
        default                => '',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge ' . $variantClass]) }}>
    {{ $slot }}
</span>
