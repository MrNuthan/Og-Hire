@extends('layouts.app')

@section('title', 'Resume Management')

@section('content')
    <div id="res-denied" hidden>
        <x-access-denied requiredCapability="can_upload_resume" />
    </div>

    <div id="res-content">
        <div class="head">
            <h1>Resume Management</h1>
            <span class="sub" id="res-count">Loading…</span>
        </div>

        <div class="note" style="margin-bottom: 14px;">
            <strong>Security Policy (RES-2 / RES-3):</strong> In production, resumes are stored outside the web document root and served only through an authenticated Laravel controller after capability checks. Direct file URLs are never exposed. (Mock mode simulates this flow without disk writes.)
        </div>

        <div class="cols">
            <div>
                <div class="card">
                    <h3>Resume Version History</h3>
                    <div class="filters">
                        <select id="res-filter-candidate" aria-label="Filter resumes by candidate">
                            <option value="">All candidates</option>
                        </select>
                    </div>
                    <div id="res-table-wrap">
                        <x-loading-state message="Loading resume versions…" />
                    </div>
                </div>
            </div>

            <div>
                <div class="card" id="res-upload-card" data-cap="can_upload_resume">
                    <h3>Upload Resume Version</h3>
                    <form id="resume-upload-form" novalidate>
                        @csrf
                        <div class="fgrid" style="grid-template-columns: 1fr;">
                            <x-form-field label="Candidate" for="res-candidate" :required="true">
                                <select id="res-candidate" name="candidate_id"></select>
                            </x-form-field>

                            <x-form-field label="Resume File (PDF or DOCX, max 5 MB)" for="res-file" :required="true">
                                <input id="res-file" name="resume_file" type="file" accept=".pdf,.docx">
                            </x-form-field>
                        </div>

                        <button type="submit" class="btn pri" style="width: 100%; margin-top: 14px;">Upload New Version</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/resumes.js') }}"></script>
@endpush
