@extends('layouts.guest')

@section('title', 'Change Password — OG Hire')

@section('content')
    <h1 style="font-size: 19px; font-weight: 650; margin-bottom: 4px;">Password Change Required</h1>
    <p style="font-size: 13px; color: var(--ink-2); margin-bottom: 16px;">
        Your password was reset by an administrator. Set a new password to continue.
    </p>

    <div id="pw-feedback" class="note bad" hidden style="margin-bottom: 14px;"></div>

    <form id="password-change-form" novalidate>
        @csrf
        <div class="fgrid" style="grid-template-columns: 1fr;">
            <x-form-field label="Current / Temporary Password" for="pw-current" :required="true">
                <div style="display: flex; gap: 6px; align-items: center;">
                    <input id="pw-current" name="current_password" type="password" style="flex: 1;">
                    <button type="button" class="btn sm" data-toggle-pw="#pw-current" aria-pressed="false">Show</button>
                </div>
            </x-form-field>

            <x-form-field label="New Password" for="pw-new" :required="true">
                <div style="display: flex; gap: 6px; align-items: center;">
                    <input id="pw-new" name="new_password" type="password" minlength="8" style="flex: 1;">
                    <button type="button" class="btn sm" data-toggle-pw="#pw-new" aria-pressed="false">Show</button>
                </div>
            </x-form-field>

            <x-form-field label="Confirm New Password" for="pw-confirm" :required="true">
                <input id="pw-confirm" name="new_password_confirmation" type="password" minlength="8">
            </x-form-field>
        </div>

        <button type="submit" class="btn pri" style="width: 100%; margin-top: 16px;">Update Password</button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/auth.js') }}"></script>
@endpush
