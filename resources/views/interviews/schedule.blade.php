@extends('layouts.app')

@section('title', 'Schedule Interview')

@section('content')
    <div id="sch-denied" hidden>
        <x-access-denied requiredCapability="can_schedule_interviews" />
    </div>

    <div id="sch-content">
        <div class="head">
            <h1>Schedule Interview</h1>
            <span class="sub">Free date &amp; time · HR coordinates invites manually</span>
            <div class="act">
                <a href="{{ route('interviews.index') }}" class="btn">Back to interviews</a>
            </div>
        </div>

        <div class="cols">
            <div>
                <div class="card">
                    <h3>Interview Details</h3>
                    <form id="schedule-interview-form" novalidate>
                        @csrf
                        <div class="fgrid">
                            <x-form-field label="Candidate" for="sch-candidate" :wide="true" :required="true">
                                <select id="sch-candidate" name="candidate_id"></select>
                            </x-form-field>

                            <x-form-field label="Valid Interview Round" for="sch-round" :wide="true" :required="true">
                                <select id="sch-round" name="round_code"></select>
                            </x-form-field>

                            <x-form-field label="Date &amp; Time (IST)" for="sch-datetime" :required="true">
                                <input id="sch-datetime" name="scheduled_at" type="datetime-local" value="2026-11-27T15:30">
                            </x-form-field>

                            <x-form-field label="Interview Mode" for="sch-mode" :required="true">
                                <select id="sch-mode" name="mode">
                                    <option value="Google Meet">Google Meet</option>
                                    <option value="Office — Jayanagar">Office — Jayanagar</option>
                                    <option value="Phone">Phone</option>
                                </select>
                            </x-form-field>

                            <div class="wide">
                                <label>Panel Members <span style="color:var(--bad)" aria-hidden="true">*</span></label>
                                <div id="sch-panel-list" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 6px; padding-top: 4px;"></div>
                            </div>
                        </div>

                        <div id="sch-ineligible-note" class="note bad" hidden style="margin-top: 12px;"></div>
                        <div id="sch-clash-warning" class="note warn" hidden style="margin-top: 12px;"></div>

                        <button type="submit" class="btn pri" id="btn-sch-submit" style="width: 100%; margin-top: 14px;">Schedule Interview</button>
                    </form>
                </div>
            </div>

            <div>
                <div class="card">
                    <h3>Scheduling Rules</h3>
                    <ul class="timeline">
                        <li><strong>Designation Rounds (INT-1):</strong> Only rounds valid for the candidate's designation and current stage can be scheduled.</li>
                        <li><strong>Free Date &amp; Time (INT-2):</strong> No rigid slot locking; HR coordinates offline.</li>
                        <li><strong>Clash Warnings (INT-3):</strong> Overlapping panel bookings show a warning but do not block scheduling.</li>
                        <li><strong>CEO Final Round (INT-4):</strong> Required for senior/flagged designations; conducted and scored by the CEO.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/interview-schedule.js') }}"></script>
@endpush
