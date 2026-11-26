@extends('layouts.app')

@section('title', 'Offers & Approvals')

@section('content')
    <div id="ofr-denied" hidden>
        <x-access-denied requiredCapability="can_propose_offer / can_approve_offer" />
    </div>

    <div id="ofr-content">
        <div class="head">
            <h1>Offers &amp; MD Approval</h1>
            <span class="sub" id="ofr-count">Loading…</span>
        </div>

        <div class="cols">
            <div>
                <div class="card">
                    <h3>Offer Pipeline &amp; Decision History</h3>
                    <div id="ofr-table-wrap">
                        <x-loading-state message="Loading offers…" />
                    </div>
                </div>
            </div>

            <div>
                <div class="card" id="ofr-propose-card" data-cap="can_propose_offer">
                    <h3>Propose Offer (HR)</h3>
                    <form id="offer-propose-form" novalidate>
                        @csrf
                        <div class="fgrid" style="grid-template-columns: 1fr;">
                            <x-form-field label="Candidate" for="ofr-candidate" :required="true">
                                <select id="ofr-candidate" name="candidate_id"></select>
                            </x-form-field>

                            <div id="ofr-blocking-box" class="note bad" hidden></div>
                            <div id="ofr-eligible-box" class="note good" hidden>
                                <strong>Eligible for Offer:</strong> Deciding round and required CEO Final Round are cleared.
                            </div>

                            <x-form-field label="Proposed Annual CTC (₹)" for="ofr-ctc" :required="true">
                                <input id="ofr-ctc" name="proposed_ctc" type="number" min="100000" step="10000" placeholder="e.g. 1250000">
                            </x-form-field>

                            <x-form-field label="CTC Preview (Indian Grouping)" for="ofr-ctc-preview">
                                <div id="ofr-ctc-preview" class="mono" style="padding: 6px 9px;">₹0</div>
                            </x-form-field>

                            <x-form-field label="Proposal Notes" for="ofr-notes">
                                <textarea id="ofr-notes" name="notes" rows="2" placeholder="Compensation breakup / joining bonus notes…"></textarea>
                            </x-form-field>
                        </div>

                        <button type="submit" class="btn pri" id="btn-ofr-propose" style="width: 100%; margin-top: 14px;">Submit Offer for MD Approval</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/offers.js') }}"></script>
@endpush
