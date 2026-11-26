@props([
    'message' => 'Loading…',
])

<div {{ $attributes->merge(['class' => 'loading-state']) }} role="status" aria-live="polite">
    {{ $message }}
</div>
