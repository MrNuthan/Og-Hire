@extends('layouts.app')

@section('title', 'Candidates')

@section('content')
    <div id="cnd-denied" hidden>
        <x-access-denied requiredCapability="can_view_all_candidates" />
    </div>

    <div id="cnd-content">
        <div class="head">
            <h1>Candidates</h1>
            <span class="sub" id="cnd-count">Loading…</span>
            <div class="act">
                <button type="button" class="btn" id="btn-cnd-export">Export CSV</button>
                <a href="{{ route('candidates.import') }}" class="btn" data-cap="can_import_candidates">Import</a>
                <a href="{{ route('candidates.create') }}" class="btn pri" data-cap="can_view_all_candidates">Add Candidate</a>
            </div>
        </div>

        <div class="card">
            <div class="filters">
                <input type="search" id="f-q" placeholder="Name, mobile or email" aria-label="Search candidates">
                <select id="f-designation" aria-label="Filter by designation">
                    <option value="">All designations</option>
                </select>
                <select id="f-stage" aria-label="Filter by stage">
                    <option value="">All stages</option>
                </select>
                <select id="f-status" aria-label="Filter by record status">
                    <option value="">Active &amp; inactive</option>
                    <option value="active">Active only</option>
                    <option value="inactive">Inactive / merged</option>
                </select>
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--ink-2);cursor:pointer;">
                    <input type="checkbox" id="f-missing-mobile"> Missing mobile
                </label>
                <button type="button" class="btn pri" id="btn-cnd-filter">Filter</button>
                <button type="button" class="btn" id="btn-cnd-reset">Reset</button>
            </div>

            <div id="cnd-table-wrap">
                <x-loading-state message="Loading candidates…" />
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/candidates.js') }}"></script>
@endpush
