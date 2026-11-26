@extends('layouts.app')

@section('title', 'Call Queue')

@section('content')
    <div id="queue-denied" hidden>
        <x-access-denied requiredCapability="can_log_calls" />
    </div>

    <div id="queue-content">
        <div class="head">
            <h1>Call queue</h1>
            <span class="sub" id="queue-count">Loading…</span>
            <div class="act">
                <button type="button" class="btn" id="btn-toggle-mine" data-cap="can_view_all_candidates">Only mine</button>
            </div>
        </div>

        <div id="queue-missing-note" class="note warn" hidden style="margin-bottom: 12px;"></div>

        <div class="card">
            <div id="queue-table-wrap">
                <x-loading-state message="Loading call queue…" />
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/call-queue.js') }}"></script>
@endpush
