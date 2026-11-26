@extends('layouts.app')

@section('title', 'Sign Out')

@section('content')
    <div class="head">
        <h1>Sign Out</h1>
        <span class="sub">Confirm ending your current session</span>
    </div>

    <div class="card" style="max-width: 460px;">
        <h3>End Session</h3>
        <p style="font-size: 13.5px; color: var(--ink-2); margin-bottom: 16px;">
            Are you sure you want to sign out of OG Hire? Any unsaved form edits will be lost.
        </p>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('dashboard') }}" class="btn">Cancel</a>
            <button type="button" class="btn danger" id="btn-confirm-logout">Yes, Sign Out</button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/auth.js') }}"></script>
@endpush
