@extends('layouts.app')

@section('title', 'Candidate Details')

@section('content')
    <div id="cnd-detail-root" data-candidate-id="{{ $candidateId }}">
        <div class="head">
            <h1 id="cnd-name">Candidate</h1>
            <span class="sub" id="cnd-designation-sub">Loading…</span>
            <div class="act">
                <a href="{{ route('resumes.index', ['candidate_id' => $candidateId]) }}" class="btn" data-cap-any="can_upload_resume,can_view_all_candidates">Resumes</a>
                <a href="{{ route('candidates.edit', ['id' => $candidateId]) }}" class="btn" data-cap="can_view_all_candidates">Edit</a>
                <a href="{{ route('calls.queue') }}" class="btn">Back to call queue</a>
                <a href="{{ route('candidates.index') }}" class="btn">All candidates</a>
            </div>
        </div>

        <div id="cnd-alerts"></div>

        <div class="cols">
            <div>
                <div class="card" id="cnd-profile-card">
                    <h3>Candidate Overview</h3>
                    <div id="cnd-facts-wrap">
                        <x-loading-state message="Loading candidate details…" />
                    </div>
                </div>

                <div class="card">
                    <h3>Call History (Append-only)</h3>
                    <div id="cnd-call-history">
                        <x-loading-state message="Loading call logs…" />
                    </div>
                </div>

                <div class="card">
                    <h3>Interview History</h3>
                    <div id="cnd-interview-history">
                        <x-loading-state message="Loading interviews…" />
                    </div>
                </div>
            </div>

            <div>
                <div class="card" id="cnd-call-form-card" data-cap="can_log_calls">
                    <h3>Log a Call</h3>
                    <form id="call-log-form" novalidate>
                        @csrf
                        <div class="fgrid">
                            <x-form-field label="Call Outcome" for="call-outcome" :wide="true" :required="true">
                                <select id="call-outcome" name="outcome"></select>
                            </x-form-field>

                            <x-form-field label="Remarks" for="call-notes" :wide="true">
                                <textarea id="call-notes" name="notes" rows="3" placeholder="Summary of conversation…"></textarea>
                            </x-form-field>

                            <div class="wide">
                                <label for="call-next-date">
                                    Next-call date
                                    <span id="next-date-req" style="color:var(--bad)" hidden>*</span>
                                </label>
                                <input id="call-next-date" name="next_call_date" type="date">
                                <div class="sub" id="next-date-hint" style="font-size:11.5px;color:var(--ink-3);margin-top:3px;">
                                    Required when outcome schedules a callback.
                                </div>
                            </div>
                        </div>

                        <h3 style="margin-top: 16px;">Optional Profile Details</h3>
                        <div class="fgrid">
                            <x-form-field label="Current CTC (₹)" for="call-curr-ctc">
                                <input id="call-curr-ctc" name="current_ctc" type="number" min="0" step="10000">
                            </x-form-field>
                            <x-form-field label="Expected CTC (₹)" for="call-exp-ctc">
                                <input id="call-exp-ctc" name="expected_ctc" type="number" min="0" step="10000">
                            </x-form-field>
                            <x-form-field label="Notice (days)" for="call-notice">
                                <input id="call-notice" name="notice_period_days" type="number" min="0" max="365">
                            </x-form-field>
                            <x-form-field label="Current city" for="call-city">
                                <input id="call-city" name="current_city" type="text">
                            </x-form-field>
                        </div>

                        <button type="submit" class="btn pri" style="width: 100%; margin-top: 14px;">Save Call Log</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/candidate-detail.js') }}"></script>
@endpush
