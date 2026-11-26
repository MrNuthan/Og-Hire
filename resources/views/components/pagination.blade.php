@props([
    'id' => 'pager',
    'summary' => 'Showing 0–0 of 0',
])

<div class="pager" id="{{ $id }}">
    <span class="pager-summary">{{ $summary }}</span>
    <div class="pages">
        {{ $slot }}
    </div>
</div>
