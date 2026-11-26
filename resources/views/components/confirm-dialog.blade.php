@props([
    'id' => 'confirm-dialog',
    'title' => 'Confirm Action',
    'message' => 'Are you sure you want to proceed?',
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'danger' => false,
])

<x-modal :id="$id" :title="$title">
    <p class="confirm-message" style="font-size: 13.5px; color: var(--ink-2);">{{ $message }}</p>
    <x-slot:footer>
        <button type="button" class="btn" data-modal-close="#{{ $id }}">{{ $cancelLabel }}</button>
        <button type="button" class="btn {{ $danger ? 'danger' : 'pri' }}" data-confirm-ok>{{ $confirmLabel }}</button>
    </x-slot:footer>
</x-modal>
