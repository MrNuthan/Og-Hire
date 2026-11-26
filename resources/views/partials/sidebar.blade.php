@php
    $currentRoute = request()->route()?->getName() ?? '';
@endphp

<aside class="side" id="side" aria-label="Primary Navigation">
    <div class="side__in">
        <div class="side__head">
            <span class="mark">OG Hire</span>
            <button type="button" class="btn-ghost-side" data-act="toggle-theme" title="Cycle light/dark theme">Theme</button>
        </div>

        <nav class="nav" id="nav">
            <div class="nav-section">Workspace</div>
            <a href="{{ route('dashboard') }}"
               data-cap="can_view_reports"
               aria-current="{{ $currentRoute === 'dashboard' ? 'page' : 'false' }}">
                <span>Dashboard</span>
            </a>
            <a href="{{ route('work.index') }}"
               aria-current="{{ $currentRoute === 'work.index' ? 'page' : 'false' }}">
                <span>Your work</span>
            </a>
            <a href="{{ route('calls.queue') }}"
               data-cap-any="can_log_calls,can_view_all_candidates"
               aria-current="{{ $currentRoute === 'calls.queue' ? 'page' : 'false' }}">
                <span>Call queue</span>
            </a>

            <div class="nav-section">Hiring Pipeline</div>
            <a href="{{ route('candidates.index') }}"
               data-cap-any="can_view_all_candidates,can_log_calls,can_assign_candidates"
               aria-current="{{ str_starts_with($currentRoute, 'candidates.') ? 'page' : 'false' }}">
                <span>Candidates</span>
            </a>
            <a href="{{ route('candidates.import') }}"
               data-cap="can_import_candidates"
               aria-current="{{ $currentRoute === 'candidates.import' ? 'page' : 'false' }}">
                <span>Import &amp; Export</span>
            </a>
            <a href="{{ route('assignments.index') }}"
               data-cap="can_assign_candidates"
               aria-current="{{ str_starts_with($currentRoute, 'assignments.') ? 'page' : 'false' }}">
                <span>Assignments</span>
            </a>
            <a href="{{ route('interviews.index') }}"
               data-cap-any="can_schedule_interviews,can_submit_feedback,can_view_all_candidates"
               aria-current="{{ str_starts_with($currentRoute, 'interviews.') ? 'page' : 'false' }}">
                <span>Interviews</span>
            </a>
            <a href="{{ route('offers.index') }}"
               data-cap-any="can_propose_offer,can_approve_offer,can_view_all_candidates"
               aria-current="{{ str_starts_with($currentRoute, 'offers.') ? 'page' : 'false' }}">
                <span>Offers</span>
            </a>
            <a href="{{ route('resumes.index') }}"
               data-cap-any="can_upload_resume,can_view_all_candidates"
               aria-current="{{ str_starts_with($currentRoute, 'resumes.') ? 'page' : 'false' }}">
                <span>Resumes</span>
            </a>

            <div class="nav-section" data-cap-any="can_manage_users,can_manage_masters,can_view_reports">Administration</div>
            <a href="{{ route('users.index') }}"
               data-cap="can_manage_users"
               aria-current="{{ str_starts_with($currentRoute, 'users.') ? 'page' : 'false' }}">
                <span>Users</span>
            </a>
            <a href="{{ route('masters.index') }}"
               data-cap="can_manage_masters"
               aria-current="{{ str_starts_with($currentRoute, 'masters.') ? 'page' : 'false' }}">
                <span>Master data</span>
            </a>
            <a href="{{ route('audit.index') }}"
               data-cap-any="can_manage_users,can_view_reports"
               aria-current="{{ str_starts_with($currentRoute, 'audit.') ? 'page' : 'false' }}">
                <span>Audit log</span>
            </a>
        </nav>

        @php
            $sidebarUser = (!config('oghire.use_mock') && auth()->check() && auth()->user()->is_active)
                ? auth()->user()->loadMissing('role')
                : null;
            $sidebarInitials = '';
            if ($sidebarUser) {
                $parts = preg_split('/[\s._-]+/', trim((string) ($sidebarUser->name ?: $sidebarUser->username)), -1, PREG_SPLIT_NO_EMPTY);
                $sidebarInitials = strtoupper(
                    count($parts) >= 2
                        ? substr($parts[0], 0, 1) . substr($parts[1], 0, 1)
                        : substr((string) ($sidebarUser->name ?: $sidebarUser->username), 0, 2)
                );
            }
        @endphp

        <div class="side__foot">
            @if(config('oghire.use_mock'))
                <label for="mock-persona-select">Mock Persona (UI Preview)</label>
                <select id="mock-persona-select" aria-label="Switch mock user persona">
                    <option value="hr">HR Manager (Deepa K)</option>
                    <option value="recruiter">Recruiter / Caller (Meera S)</option>
                    <option value="panel">Interviewer / Panel (Sandhya)</option>
                    <option value="ceo">CEO (Oraiyan Groups)</option>
                    <option value="admin">Admin / MD (Vishal)</option>
                </select>
            @endif

            <div class="side-account" id="sidebar-account" @if(!$sidebarUser) hidden @endif>
                <div class="side-account__menu" id="sidebar-account-menu" role="menu" aria-label="Account actions" hidden>
                    <a href="{{ route('auth.password-change') }}" class="side-account__item" role="menuitem">
                        <span>Change Password</span>
                    </a>
                    <button type="button" class="side-account__item side-account__item--danger" data-act="sidebar-logout" role="menuitem">
                        <span>Sign Out</span>
                    </button>
                </div>

                <button type="button"
                        class="side-account__btn"
                        id="sidebar-account-toggle"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-controls="sidebar-account-menu">
                    <span class="side-account__avatar" id="sidebar-account-avatar" aria-hidden="true">{{ $sidebarInitials }}</span>
                    <span class="side-account__meta">
                        <span class="side-account__name" id="sidebar-account-username">{{ $sidebarUser?->username }}</span>
                        <span class="side-account__sub" id="sidebar-account-sub">{{ $sidebarUser ? trim(($sidebarUser->name ?? '') . ($sidebarUser->role?->name ? ' · ' . $sidebarUser->role->name : ''), ' ·') : '' }}</span>
                    </span>
                    <svg class="side-account__chev" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M4 10L8 6L12 10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>

            <div class="side__actions" id="sidebar-signin" @if($sidebarUser) hidden @endif>
                <a href="{{ route('auth.login') }}" class="btn-ghost-side" style="flex:1">{{ config('oghire.use_mock') ? 'Sign in / Switch' : 'Sign in' }}</a>
            </div>
        </div>
    </div>
</aside>
