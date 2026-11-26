@extends('layouts.app')

@section('title', 'Foundation Shell')

@section('content')
    <div class="head">
        <h1>OG Hire — Phase 1 Foundation</h1>
        <span class="sub">Laravel {{ app()->version() }} · Blade + jQuery · Mock Mode {{ config('oghire.use_mock') ? 'ON' : 'OFF' }}</span>
        <div class="act">
            <button type="button" class="btn" id="btn-test-toast">Test Toast</button>
            <button type="button" class="btn pri" id="btn-test-modal">Open Sample Modal</button>
        </div>
    </div>

    <div class="kpis">
        <x-kpi-card label="Designations (Master)" value="16" hint="Exact REQUIREMENTS.md list" />
        <x-kpi-card label="Capability Flags" value="12" hint="Centralized UI visibility" />
        <x-kpi-card label="User Roles" value="5" hint="Admin/MD, HR, Recruiter, Panel, CEO" />
        <x-kpi-card label="Display Timezone" value="IST" hint="Asia/Kolkata · DD/MM/YYYY" />
    </div>

    <div class="cols">
        <div>
            <div class="card">
                <h3>Reusable Components &amp; Formatting Preview</h3>
                <x-data-table id="foundation-sample-table">
                    <x-slot:head>
                        <tr>
                            <th>Candidate (UTF-8)</th>
                            <th>Designation</th>
                            <th>Status</th>
                            <th class="num opt">Expected CTC</th>
                        </tr>
                    </x-slot:head>
                    <tr>
                        <td>
                            <span class="nm">ಅನಿತಾ ರಾವ್</span>
                            <span class="sub">Kannada script · 20/11/2026</span>
                        </td>
                        <td>UIUXDesigner</td>
                        <td><x-status-badge variant="good">Call done</x-status-badge></td>
                        <td class="num opt">₹24,00,000</td>
                    </tr>
                    <tr>
                        <td>
                            <span class="nm">அருண் குமார்</span>
                            <span class="sub">Tamil script · 26/11/2026</span>
                        </td>
                        <td>BDERealEstateSales</td>
                        <td><x-status-badge variant="warn">Screened</x-status-badge></td>
                        <td class="num opt">₹8,50,000</td>
                    </tr>
                    <tr>
                        <td>
                            <span class="nm">Arun Thomas</span>
                            <span class="sub">Missing mobile number</span>
                        </td>
                        <td>ITHead</td>
                        <td><x-status-badge variant="bad">Excluded from queue</x-status-badge></td>
                        <td class="num opt">—</td>
                    </tr>
                </x-data-table>
            </div>
        </div>

        <div>
            <div class="card">
                <h3>Mock Service Status</h3>
                <div id="mock-service-status">
                    <x-loading-state message="Checking mock service layer…" />
                </div>
            </div>

            <div class="card">
                <h3>Implementation Phases</h3>
                <x-timeline>
                    <li><strong>Phase 1 — Laravel Foundation</strong> <span class="when">Active · Layout, Tokens, Components, Mocks</span></li>
                    <li><strong>Phase 2 — Core Screens</strong> <span class="when">Next · Auth, Dashboard, Work, Queue, Candidates, Calls, Interviews</span></li>
                    <li><strong>Phase 3–6 — Operations &amp; Admin</strong> <span class="when">Pending · Import/Export, Assignment, Offers, Resumes, Users, Masters, Audit</span></li>
                </x-timeline>
            </div>
        </div>
    </div>

    <x-modal id="foundation-sample-modal" title="Sample Reusable Modal">
        <p style="font-size: 13.5px; color: var(--ink-2);">
            This modal uses the shared <code class="ep">&lt;x-modal&gt;</code> Blade component and closes via Escape or the close button.
        </p>
        <x-slot:footer>
            <button type="button" class="btn" data-modal-close="#foundation-sample-modal">Close</button>
        </x-slot:footer>
    </x-modal>
@endsection

@push('scripts')
<script>
$(function () {
    $('#btn-test-toast').on('click', function () {
        window.OGHire.toast('Centralized toast notification working.', 'ok');
    });

    $('#btn-test-modal').on('click', function () {
        $('#foundation-sample-modal').prop('hidden', false);
    });

    function loadMockStatus() {
        Promise.all([
            window.OGHireServices.me(),
            window.OGHireServices.masters(),
            window.OGHireServices.worklist()
        ]).then(function (results) {
            var me = results[0];
            var masters = results[1];
            var work = results[2];
            var esc = window.OGHire.format.esc;

            $('#mock-service-status').html(
                '<dl class="facts">' +
                    '<dt>Persona</dt><dd>' + esc(me.name) + '</dd>' +
                    '<dt>Role</dt><dd>' + esc(me.role) + '</dd>' +
                    '<dt>Capabilities</dt><dd class="num">' + me.capabilities.length + ' active</dd>' +
                    '<dt>Designations</dt><dd class="num">' + masters.designations.length + ' loaded</dd>' +
                    '<dt>Call Outcomes</dt><dd class="num">' + masters.outcomes.length + ' loaded</dd>' +
                    '<dt>Queue Waiting</dt><dd class="num">' + work.calls_waiting + '</dd>' +
                '</dl>'
            );
        }).catch(function (err) {
            $('#mock-service-status').html('<div class="note bad">' + window.OGHire.format.esc(err.message) + '</div>');
        });
    }

    loadMockStatus();
    $(document).on('oghire:persona-changed', loadMockStatus);
});
</script>
@endpush
