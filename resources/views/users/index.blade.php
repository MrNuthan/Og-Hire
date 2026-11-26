@extends('layouts.app')

@section('title', 'User Management')

@section('content')
    <div id="usr-denied" hidden>
        <x-access-denied requiredCapability="can_manage_users" />
    </div>

    <div id="usr-content">
        <div class="head">
            <h1>User &amp; Role Management</h1>
            <span class="sub" id="usr-count">Loading…</span>
            <div class="act">
                <button type="button" class="btn pri" id="btn-usr-new">Create User</button>
            </div>
        </div>

        <div class="note" style="margin-bottom: 14px;">
            <strong>Policy (USR-1 to USR-3, AUTH-5):</strong> Users are never deleted—only deactivated. Each user has exactly one role carrying capability flags. Deactivating a user displays their assigned candidates first so assignments are not orphaned.
        </div>

        <div class="card">
            <h3>System Users</h3>
            <div id="usr-table-wrap">
                <x-loading-state message="Loading users…" />
            </div>
        </div>

        <div class="card">
            <h3>Roles &amp; Capability Bundles</h3>
            <div id="usr-roles-wrap">
                <x-loading-state message="Loading roles…" />
            </div>
        </div>
    </div>

    <x-modal id="usr-form-modal" title="Create / Edit User">
        <form id="usr-form" novalidate>
            @csrf
            <input type="hidden" id="usr-id" value="">
            <div class="fgrid" style="grid-template-columns: 1fr;">
                <x-form-field label="Username" for="usr-username" :required="true">
                    <input id="usr-username" name="username" type="text" placeholder="e.g. kavya.rec">
                </x-form-field>
                <x-form-field label="Full Name" for="usr-name" :required="true">
                    <input id="usr-name" name="name" type="text" placeholder="e.g. Kavya Hegde">
                </x-form-field>
                <x-form-field label="Role (1 role per user)" for="usr-role" :required="true">
                    <select id="usr-role" name="role"></select>
                </x-form-field>
                <div id="usr-password-fields" class="fgrid" style="grid-template-columns: 1fr;">
                    <x-form-field label="Initial Password (min 10 chars)" for="usr-password" :required="true">
                        <div class="pw-wrap">
                            <input id="usr-password" name="password" type="password" autocomplete="new-password" minlength="10" placeholder="Minimum 10 characters">
                            <button type="button" class="pw-toggle" data-toggle-pw="#usr-password" aria-pressed="false" aria-label="Show password">Show</button>
                        </div>
                    </x-form-field>
                    <x-form-field label="Confirm Password" for="usr-password-confirm" :required="true">
                        <div class="pw-wrap">
                            <input id="usr-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" placeholder="Re-enter initial password">
                            <button type="button" class="pw-toggle" data-toggle-pw="#usr-password-confirm" aria-pressed="false" aria-label="Show password">Show</button>
                        </div>
                    </x-form-field>
                </div>
                <div id="usr-role-caps" class="note" style="margin-top: 2px;"></div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-modal-close="#usr-form-modal">Cancel</button>
                <button type="submit" class="btn pri">Save User</button>
            </div>
        </form>
    </x-modal>

    <x-modal id="usr-deactivate-modal" title="Confirm User Deactivation (USR-3)">
        <div id="usr-deactivate-body" style="font-size: 13.5px;"></div>
        <div class="modal-foot">
            <button type="button" class="btn" data-modal-close="#usr-deactivate-modal">Cancel</button>
            <button type="button" class="btn danger" id="btn-confirm-deactivate">Deactivate User</button>
        </div>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/users.js') }}"></script>
@endpush
