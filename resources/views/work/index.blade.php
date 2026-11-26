@extends('layouts.app')

@section('title', 'Your Work')

@section('content')
    <div class="head">
        <h1>Your work</h1>
        <span class="sub" id="work-user-sub">Loading…</span>
    </div>

    <div class="tiles" id="work-tiles">
        <x-loading-state message="Loading worklist…" />
    </div>

    <div class="card">
        <h3>Operational Worklist</h3>
        <p style="font-size: 13px; color: var(--ink-2);">
            Phase 1 sends no automated emails or SMS, so this screen acts as the action hub. Every tile navigates directly to the filtered list it counts.
        </p>
        <div class="note" style="margin-top: 10px;">
            <strong>Note:</strong> "Invites not sent" is retained as a prototype presentation item for manual invitation tracking until confirmed.
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/work.js') }}"></script>
@endpush
