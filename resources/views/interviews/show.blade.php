@extends('layouts.app')

@section('title', 'Interview Details')

@section('content')
    <div id="itv-detail-root" data-interview-id="{{ $interviewId }}">
        <div class="head">
            <h1 id="itv-title">Interview {{ $interviewId }}</h1>
            <span class="sub" id="itv-sub">Loading…</span>
            <div class="act">
                <button type="button" class="btn" id="btn-open-reschedule" data-cap="can_schedule_interviews">Reschedule</button>
                <a href="{{ route('interviews.index') }}" class="btn">All interviews</a>
            </div>
        </div>

        <div id="itv-lineage-note" class="note warn" hidden style="margin-bottom: 12px;"></div>
        <div id="itv-ceo-note" class="note warn" hidden style="margin-bottom: 12px;">
            <strong>CEO Final Round (INT-4):</strong> Only the CEO may conduct and score this final round.
        </div>

        <div class="cols">
            <div>
                <div class="card">
                    <h3>Interview Overview</h3>
                    <div id="itv-facts-wrap">
                        <x-loading-state message="Loading interview details…" />
                    </div>
                </div>

                <div class="card">
                    <h3>Submitted Panel Feedback</h3>
                    <div id="itv-feedback-list">
                        <x-loading-state message="Loading feedback…" />
                    </div>
                </div>
            </div>

            <div>
                <div class="card" id="itv-scorecard-card" data-cap="can_submit_feedback">
                    <h3>Scorecard &amp; Feedback</h3>
                    <div id="itv-locked-note" class="note good" hidden style="margin-bottom: 12px;"></div>

                    <form id="itv-feedback-form" novalidate>
                        @csrf
                        <div id="itv-criteria-inputs" class="fgrid" style="grid-template-columns: 1fr;"></div>

                        <div class="fgrid" style="grid-template-columns: 1fr; margin-top: 10px;">
                            <x-form-field label="Overall Verdict" for="fb-verdict" :required="true">
                                <select id="fb-verdict" name="verdict">
                                    <option value="">Select verdict…</option>
                                    <option value="PASS">PASS — Cleared</option>
                                    <option value="HOLD">HOLD — Follow-up</option>
                                    <option value="REJECT">REJECT — Rejected</option>
                                </select>
                            </x-form-field>

                            <x-form-field label="Panel Notes" for="fb-notes">
                                <textarea id="fb-notes" name="notes" rows="3" placeholder="Strengths, concerns, and hiring recommendation…"></textarea>
                            </x-form-field>
                        </div>

                        <button type="submit" class="btn pri" id="btn-fb-submit" style="width: 100%; margin-top: 14px;">Submit Scorecard</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <x-modal id="reschedule-modal" title="Reschedule Interview (Preserves Original)">
        <form id="reschedule-form" novalidate>
            @csrf
            <div class="fgrid" style="grid-template-columns: 1fr;">
                <x-form-field label="New Date &amp; Time (IST)" for="rs-datetime" :required="true">
                    <input id="rs-datetime" name="scheduled_at" type="datetime-local" value="2026-11-29T11:00">
                </x-form-field>
                <x-form-field label="Interview Mode" for="rs-mode">
                    <select id="rs-mode" name="mode">
                        <option value="Google Meet">Google Meet</option>
                        <option value="Office — Jayanagar">Office — Jayanagar</option>
                        <option value="Phone">Phone</option>
                    </select>
                </x-form-field>
            </div>
            <div id="rs-clash-warning" class="note warn" hidden style="margin-top: 10px;"></div>
            <div class="note" style="margin-top: 10px;">
                Rescheduling marks <strong class="mono">{{ $interviewId }}</strong> as <strong>Rescheduled</strong> and creates a new linked interview record (`INT-7`).
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close="#reschedule-modal">Cancel</button>
                <button type="submit" class="btn pri">Confirm Reschedule</button>
            </div>
        </form>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/interview-detail.js') }}"></script>
@endpush
