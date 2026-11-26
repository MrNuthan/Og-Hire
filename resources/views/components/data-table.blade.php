@props([
    'id' => null,
])

<div class="tablewrap">
    <table @if($id) id="{{ $id }}" @endif {{ $attributes }}>
        @isset($head)
            <thead>{{ $head }}</thead>
        @endisset
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
