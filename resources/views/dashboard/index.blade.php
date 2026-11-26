@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div id="dash-denied" hidden>
        <x-access-denied requiredCapability="can_view_reports" />
    </div>

    <div id="dash-content">
        <div class="head">
            <h1>Dashboard</h1>
            <span class="sub" id="dash-range-label">Loading range…</span>
            <div class="act">
                <button type="button" class="btn" id="btn-dash-export">Export Report CSV</button>
            </div>
        </div>

        <div class="card" style="margin-bottom: 14px;">
            <div class="filters" style="margin: 0;">
                <div class="seg" role="group" aria-label="Date range presets">
                    <button type="button" data-range="7" aria-pressed="false">7 days</button>
                    <button type="button" data-range="30" aria-pressed="true">30 days</button>
                    <button type="button" data-range="90" aria-pressed="false">90 days</button>
                    <button type="button" data-range="365" aria-pressed="false">365 days</button>
                </div>
                <input type="date" id="d-from" aria-label="From date">
                <input type="date" id="d-to" aria-label="To date">
                <button type="button" class="btn pri" id="btn-apply-range">Apply</button>
            </div>
        </div>

        <div class="kpis" id="dash-kpis">
            <x-loading-state message="Loading KPIs…" />
        </div>

        <div class="cols">
            <div class="card">
                <h3>Calls per day</h3>
                <div id="dash-chart">
                    <x-loading-state message="Loading chart…" />
                </div>
                <div class="note">Sundays sit at zero. Hover a column for the exact count.</div>
            </div>

            <div class="card">
                <h3>Pipeline funnel</h3>
                <div class="funnel" id="dash-funnel">
                    <x-loading-state message="Loading funnel…" />
                </div>
            </div>
        </div>

        <div class="card">
            <h3>By designation (16 master designations)</h3>
            <x-data-table id="dash-designation-table">
                <x-slot:head>
                    <tr>
                        <th>Designation</th>
                        <th class="num">Candidates</th>
                        <th class="num opt">Screened</th>
                        <th class="num opt">Called</th>
                        <th class="num opt">Unreachable</th>
                        <th class="opt">CEO Round</th>
                    </tr>
                </x-slot:head>
                <tr><td colspan="6"><x-loading-state message="Loading breakdown…" /></td></tr>
            </x-data-table>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/dashboard.js') }}"></script>
@endpush
