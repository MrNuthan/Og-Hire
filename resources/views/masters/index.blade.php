@extends('layouts.app')

@section('title', 'Master Data')

@section('content')
    <div id="mst-denied" hidden>
        <x-access-denied requiredCapability="can_manage_masters" />
    </div>

    <div id="mst-content">
        <div class="head">
            <h1>Master Data</h1>
            <span class="sub">Designations, evaluation criteria, interview rounds &amp; call outcome flags</span>
        </div>

        <div class="card">
            <h3>Designations</h3>
            <div class="filters">
                <input id="mst-des-search" type="search" placeholder="Search name, slug, or ID…" style="min-width:220px;">
                <select id="mst-des-active-filter">
                    <option value="all">All statuses</option>
                    <option value="1">Active only</option>
                    <option value="0">Inactive only</option>
                </select>
                <select id="mst-des-ceo-filter">
                    <option value="all">All CEO final settings</option>
                    <option value="1">CEO final required</option>
                    <option value="0">No CEO final</option>
                </select>
                <button type="button" class="btn pri sm" id="btn-mst-new-des">New Designation</button>
            </div>
            <div id="mst-designations-wrap">
                <x-loading-state message="Loading designations…" />
            </div>
        </div>

        <div class="card">
            <h3>Call Outcomes &amp; Behaviour Flags</h3>
            <div class="filters">
                <button type="button" class="btn pri sm" id="btn-mst-new-outcome">Add / Update Outcome</button>
            </div>
            <div id="mst-outcomes-wrap">
                <x-loading-state message="Loading call outcomes…" />
            </div>
        </div>
    </div>

    <x-modal id="mst-des-modal" title="Designation Configuration">
        <form id="mst-des-form" novalidate>
            @csrf
            <input type="hidden" id="mst-des-id" value="">
            <div class="fgrid">
                <x-form-field label="Designation Name" for="mst-des-name" :required="true">
                    <input id="mst-des-name" type="text" placeholder="e.g. OperationsHead">
                </x-form-field>
                <x-form-field label="Slug" for="mst-des-slug">
                    <input id="mst-des-slug" type="text" placeholder="Auto-generated if blank">
                </x-form-field>
                <div style="grid-column:1 / -1;">
                    <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:13px;color:var(--ink-1);cursor:pointer;">
                        <input id="mst-des-ceo" type="checkbox"> Mandatory CEO Final Round (<code>requires_ceo_final</code>)
                    </label>
                </div>
                <x-form-field label="Panel Interview Probe" for="mst-des-probe" :wide="true">
                    <textarea id="mst-des-probe" rows="3"></textarea>
                </x-form-field>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close="#mst-des-modal">Cancel</button>
                <button type="submit" class="btn pri">Save Designation</button>
            </div>
        </form>
    </x-modal>

    <x-modal id="mst-config-modal" title="Criteria &amp; Interview Rounds">
        <input type="hidden" id="mst-cfg-des-id" value="">
        <div class="sub" id="mst-cfg-des-label" style="margin-bottom:12px;"></div>

        <h4 style="margin:0 0 8px;">Evaluation Criteria</h4>
        <div id="mst-criteria-wrap" style="margin-bottom:12px;"></div>
        <form id="mst-crit-form" class="fgrid" style="margin-bottom:18px;" novalidate>
            <input type="hidden" id="mst-crit-id" value="">
            <x-form-field label="Criterion" for="mst-crit-name" :required="true">
                <input id="mst-crit-name" type="text" placeholder="Criterion name">
            </x-form-field>
            <x-form-field label="Weight (1–100)" for="mst-crit-weight" :required="true">
                <input id="mst-crit-weight" type="number" min="1" max="100" value="10">
            </x-form-field>
            <x-form-field label="Sort Order" for="mst-crit-order" :required="true">
                <input id="mst-crit-order" type="number" min="1" value="1">
            </x-form-field>
            <x-form-field label="Description" for="mst-crit-desc">
                <input id="mst-crit-desc" type="text" placeholder="Optional guidance">
            </x-form-field>
            <div style="grid-column:1 / -1;display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="btn sm" id="btn-mst-crit-reset">Reset</button>
                <button type="submit" class="btn pri sm">Save Criterion</button>
            </div>
        </form>

        <h4 style="margin:0 0 8px;">Interview Rounds</h4>
        <div id="mst-rounds-wrap" style="margin-bottom:12px;"></div>
        <form id="mst-round-form" class="fgrid" novalidate>
            <input type="hidden" id="mst-round-id" value="">
            <x-form-field label="Round Name" for="mst-round-name" :required="true">
                <input id="mst-round-name" type="text" placeholder="e.g. Technical Panel">
            </x-form-field>
            <x-form-field label="Order" for="mst-round-order" :required="true">
                <input id="mst-round-order" type="number" min="1" value="1">
            </x-form-field>
            <div style="display:flex;align-items:center;gap:16px;grid-column:1 / -1;">
                <label style="display:flex;align-items:center;gap:6px;text-transform:none;font-size:13px;cursor:pointer;">
                    <input id="mst-round-deciding" type="checkbox"> Deciding Round
                </label>
                <label style="display:flex;align-items:center;gap:6px;text-transform:none;font-size:13px;cursor:pointer;">
                    <input id="mst-round-ceo" type="checkbox"> CEO Final Round
                </label>
            </div>
            <div style="grid-column:1 / -1;display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="btn sm" id="btn-mst-round-reset">Reset</button>
                <button type="submit" class="btn pri sm">Save Round</button>
            </div>
        </form>

        <div class="modal-foot" style="margin-top:16px;">
            <button type="button" class="btn" data-modal-close="#mst-config-modal">Close</button>
        </div>
    </x-modal>

    <x-modal id="mst-out-modal" title="Add / Update Call Outcome">
        <form id="mst-out-form" novalidate>
            @csrf
            <input type="hidden" id="mst-out-id" value="">
            <div class="fgrid">
                <x-form-field label="Outcome Code" for="mst-out-code" :required="true">
                    <input id="mst-out-code" name="code" type="text" placeholder="e.g. FOLLOW_UP_LATER">
                </x-form-field>
                <x-form-field label="Stage Action" for="mst-out-action">
                    <select id="mst-out-action">
                        <option value="hold">Hold</option>
                        <option value="advance">Advance</option>
                        <option value="callback">Callback</option>
                        <option value="reject">Reject</option>
                        <option value="unreachable">Unreachable</option>
                        <option value="none">None</option>
                    </select>
                </x-form-field>
                <x-form-field label="Label" for="mst-out-label" :wide="true" :required="true">
                    <input id="mst-out-label" name="label" type="text" placeholder="Display label">
                </x-form-field>
                <div>
                    <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:13px;color:var(--ink-1);cursor:pointer;">
                        <input id="mst-out-connected" type="checkbox"> Connected call
                    </label>
                </div>
                <div>
                    <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-size:13px;color:var(--ink-1);cursor:pointer;">
                        <input id="mst-out-followup" type="checkbox"> Requires next-call date
                    </label>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close="#mst-out-modal">Cancel</button>
                <button type="submit" class="btn pri">Save Outcome</button>
            </div>
        </form>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/masters.js') }}"></script>
@endpush
