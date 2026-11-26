@props([
    'message' => 'No records found.',
])

<div {{ $attributes->merge(['class' => 'empty']) }}>
    {{ $message }}
</div>
