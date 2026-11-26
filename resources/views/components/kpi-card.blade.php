@props([
    'label',
    'value' => '0',
    'delta' => null,
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'kpi']) }}>
    <div class="l">{{ $label }}</div>
    <div class="v">{{ $value }}</div>
    @if(!is_null($delta))
        @if($delta > 0)
            <div class="d up">&#9650; {{ $delta }} vs previous</div>
        @elseif($delta < 0)
            <div class="d down">&#9660; {{ abs($delta) }} vs previous</div>
        @else
            <div class="d flat">no change</div>
        @endif
    @endif
    @if($hint)
        <div class="l" style="color: var(--ink-3)">{{ $hint }}</div>
    @endif
</div>
