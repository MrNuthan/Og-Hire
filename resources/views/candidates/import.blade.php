@extends('layouts.app')

@section('title', 'Import & Export')

@section('content')
    <div id="imp-denied" hidden>
        <x-access-denied requiredCapability="can_import_candidates" />
    </div>

    <div id="imp-content">
        <div class="head">
            <h1>Candidate Import &amp; Export</h1>
            <span class="sub">Dry-run preview before confirmation · Atomic database commit</span>
            <div class="act">
                <a href="{{ route('candidates.index') }}" class="btn">Back to candidates</a>
            </div>
        </div>

        <div class="cols">
            <div>
                <div class="card">
                    <h3>1. Select CSV / Excel File</h3>
                    <div class="fgrid" style="grid-template-columns: 1fr;">
                        <x-form-field label="Upload CSV or Excel (.csv, .xlsx, .xls)" for="imp-file" :wide="true">
                            <input id="imp-file" type="file" accept=".csv,.xlsx,.xls">
                        </x-form-field>
                        <x-form-field label="Batch Country Code (required only if CSV rows lack + prefix)" for="imp-country-code" :wide="true">
                            <select id="imp-country-code">
                                <option value="">None (require +E.164 in file)</option>
                                <option value="+91">+91 (India)</option>
                                <option value="+1">+1 (US / Canada)</option>
                                <option value="+44">+44 (UK)</option>
                                <option value="+971">+971 (UAE)</option>
                            </select>
                        </x-form-field>
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px;">
                        <button type="button" class="btn pri" id="btn-run-dry">Run Dry-Run Preview</button>
                        <button type="button" class="btn" id="btn-load-sample-import">Load Sample Batch (Duplicates &amp; Loose Designations)</button>
                    </div>
                </div>

                <div class="card" id="imp-preview-card" hidden>
                    <h3>2. Dry-Run Preview</h3>
                    <div class="kpis" id="imp-summary-kpis"></div>
                    <div id="imp-preview-table"></div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 14px;">
                        <button type="button" class="btn pri" id="btn-confirm-import">Confirm Mock Import</button>
                        <button type="button" class="btn" id="btn-cancel-import">Discard Preview</button>
                    </div>
                </div>

                <div class="card" id="imp-result-card" hidden>
                    <h3>3. Import Result Summary (Mock)</h3>
                    <div id="imp-result-body"></div>
                </div>
            </div>

            <div>
                <div class="card">
                    <h3>Import Rules (CND-1 to CND-5)</h3>
                    <ul class="timeline">
                        <li><strong>Identity key:</strong> Mobile number (`CND-1`).</li>
                        <li><strong>Loose designation match:</strong> Case &amp; space insensitive, e.g. <code class="ep">BDE RealEstate Sales</code> → <code class="ep">BDERealEstateSales</code>.</li>
                        <li><strong>Duplicate handling:</strong> Never deleted. Marked <strong>inactive</strong> with <code class="ep">inactive_reason</code> and <code class="ep">merged_into</code>.</li>
                        <li><strong>Missing mobile:</strong> Flagged and excluded from the call queue.</li>
                        <li><strong>UTF-8 support:</strong> Preserves Kannada and Tamil scripts.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/import.js') }}"></script>
@endpush
