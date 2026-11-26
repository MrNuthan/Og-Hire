@props([
    'title' => 'Could not load data',
    'message' => 'An unexpected error occurred.',
])

<div {{ $attributes->merge(['class' => 'error-state']) }} role="alert">
    <h4>{{ $title }}</h4>
    <p>{{ $message }}</p>
</div>
