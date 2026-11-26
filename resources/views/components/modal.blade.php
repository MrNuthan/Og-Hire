@props([
    'id',
    'title' => 'Details',
])

<div class="modal-backdrop" id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <h3 id="{{ $id }}-title">{{ $title }}</h3>
            <button type="button" class="btn sm" data-modal-close="#{{ $id }}" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="modal-foot">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
