@props([
    'label',
    'for' => null,
    'wide' => false,
    'required' => false,
])

<div class="{{ $wide ? 'wide' : '' }}">
    <label @if($for) for="{{ $for }}" @endif>
        {{ $label }}
        @if($required)
            <span style="color: var(--bad)" aria-hidden="true">*</span>
        @endif
    </label>
    {{ $slot }}
</div>
