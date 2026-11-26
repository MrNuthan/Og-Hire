@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
    <div id="aud-denied" hidden>
        <x-access-denied requiredCapability="can_manage_users / can_view_reports" />
    </div>

    <div id="aud-content">
        <div class="head">
            <h1>Audit Log</h1>
            <span class="sub" id="aud-count">Read-only · IST timestamps · Sensitive fields redacted</span>
        </div>

        <div class="note" style="margin-bottom: 14px;">
            <strong>Immutability &amp; Redaction (AUD-1 to AUD-4):</strong> Audit rows cannot be edited or deleted. Passwords, PAN, Aadhaar, and bank account fields are redacted at write time (<code class="ep">[REDACTED]</code>).
        </div>

        <div class="card">
            <div class="filters">
                <input type="search" id="aud-q" placeholder="Filter by actor, action or object ID" aria-label="Search audit log">
                <select id="aud-type" aria-label="Filter by object type">
                    <option value="">All object types</option>
                    <option value="Offer">Offer</option>
                    <option value="Candidate">Candidate</option>
                    <option value="User">User</option>
                    <option value="Master">Master</option>
                </select>
                <button type="button" class="btn pri" id="btn-aud-filter">Filter</button>
                <button type="button" class="btn" id="btn-aud-reset">Reset</button>
            </div>

            <div id="aud-table-wrap">
                <x-loading-state message="Loading audit log…" />
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/audit.js') }}"></script>
@endpush
