@extends('layouts.app')

@section('title', 'Interviews')

@section('content')
    <div id="itv-denied" hidden>
        <x-access-denied requiredCapability="can_schedule_interviews / can_submit_feedback" />
    </div>

    <div id="itv-content">
        <div class="head">
            <h1>Interviews</h1>
            <span class="sub" id="itv-count">Loading…</span>
            <div class="act">
                <button type="button" class="btn" id="btn-itv-toggle" data-cap="can_view_all_candidates">Only mine</button>
                <a href="{{ route('interviews.create') }}" class="btn pri" data-cap="can_schedule_interviews">Schedule Interview</a>
            </div>
        </div>

        <div class="card">
            <h3>Upcoming Interviews</h3>
            <div id="itv-upcoming-wrap">
                <x-loading-state message="Loading upcoming interviews…" />
            </div>
        </div>

        <div class="card">
            <h3>Completed Interviews</h3>
            <div id="itv-completed-wrap">
                <x-loading-state message="Loading completed interviews…" />
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/interviews.js') }}"></script>
@endpush
