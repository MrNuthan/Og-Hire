@props([
    'emptyText' => 'No records yet.',
])

<ul {{ $attributes->merge(['class' => 'timeline']) }}>
    @if(trim($slot) !== '')
        {{ $slot }}
    @else
        <li style="color: var(--ink-3)">{{ $emptyText }}</li>
    @endif
</ul>
