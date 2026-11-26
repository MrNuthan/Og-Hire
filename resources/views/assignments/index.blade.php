@extends('layouts.app')

@section('title', 'Candidate Assignment')

@section('content')
    <div id="asg-denied" hidden>
        <x-access-denied requiredCapability="can_assign_candidates" />
    </div>

    <div id="asg-content">
        <div class="head">
            <h1>Candidate Assignment</h1>
            <span class="sub" id="asg-pool-count">Loading unassigned pool…</span>
        </div>

        <div class="card" style="margin-bottom: 14px;">
            <h3>Unassigned Pool by Designation</h3>
            <div id="asg-designation-chips" class="filters" style="margin-bottom: 0;">
                <x-loading-state message="Loading counts…" />
            </div>
        </div>

        <div class="cols">
            <div>
                <div class="card">
                    <h3>Unassigned Candidates</h3>
                    <div class="filters">
                        <button type="button" class="btn sm" id="btn-select-50">Select First 50</button>
                        <button type="button" class="btn sm" id="btn-select-clear">Clear Selection</button>
                        <span class="sub" id="asg-selected-count">0 selected</span>
                    </div>
                    <div id="asg-pool-table">
                        <x-loading-state message="Loading unassigned candidates…" />
                    </div>
                </div>

                <div class="card">
                    <h3>Reassignment History</h3>
                    <div id="asg-history-table">
                        <x-loading-state message="Loading history…" />
                    </div>
                </div>
            </div>

            <div>
                <div class="card">
                    <h3>Assign Selected</h3>
                    <div class="fgrid" style="grid-template-columns: 1fr;">
                        <x-form-field label="Individual / Bulk Caller" for="asg-single-caller">
                            <select id="asg-single-caller"></select>
                        </x-form-field>
                    </div>
                    <button type="button" class="btn pri" id="btn-assign-bulk" style="width: 100%; margin-top: 10px;">Assign to Selected Caller</button>

                    <h3 style="margin-top: 18px;">Round-Robin Distribution</h3>
                    <p style="font-size: 12.5px; color: var(--ink-2); margin-bottom: 8px;">
                        Distribute selected candidates evenly across multiple callers in one action.
                    </p>
                    <div id="asg-rr-callers" style="display: grid; gap: 6px; margin-bottom: 12px;"></div>
                    <button type="button" class="btn pri" id="btn-assign-rr" style="width: 100%;">Distribute Round-Robin</button>
                </div>

                <div class="card">
                    <h3>Caller Workload (Open Candidates)</h3>
                    <div id="asg-workload-wrap">
                        <x-loading-state message="Loading workload…" />
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/assignments.js') }}"></script>
@endpush
