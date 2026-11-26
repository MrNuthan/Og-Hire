@extends('layouts.guest')

@section('title', 'Sign In — OG Hire')
@section('body_class', 'auth-split-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/login.css') }}">
@endpush

@section('full_bleed')
    <div class="auth-split">
        <section class="auth-brand" aria-label="OG Hire Platform Overview">
            <div class="auth-brand__top">
                <div class="auth-wordmark">
                    <span class="auth-wordmark__badge" aria-hidden="true">OG</span>
                    <span class="auth-wordmark__text">
                        <span class="auth-wordmark__name">OG Hire</span>
                        <span class="auth-wordmark__org">Oraiyan Groups · Talent Acquisition</span>
                    </span>
                </div>
            </div>

            <div class="auth-brand__main">
                <span class="auth-eyebrow">HR Screening &amp; Interview Governance</span>
                <h2>Structured hiring, from first call to final offer.</h2>
                <p class="auth-brand__lead">
                    Centralized candidate queues, append-only call tracking, panel scorecards, CEO final rounds, and MD offer approvals in one workspace.
                </p>
                <ul class="auth-pillars">
                    <li>Priority call queues with caller ownership and follow-up tracking</li>
                    <li>Designation-specific interview rounds and one-time panel scorecards</li>
                    <li>Capability-governed workflows with complete IST audit history</li>
                </ul>
            </div>

            <div class="auth-brand__foot">
                <span>Oraiyan Groups Internal Portal</span>
                <span class="mono">IST · Asia/Kolkata</span>
            </div>
        </section>

        <main class="auth-form-pane">
            <div class="auth-card">
                <div class="auth-card__head">
                    <h1>Sign in to your account</h1>
                    <p>Enter your Oraiyan Groups credentials to access your hiring workspace.</p>
                </div>

                <div id="auth-session-expired" class="note warn" hidden style="margin-bottom: 16px;">
                    Your session has expired. Please sign in again to continue.
                </div>

                <div id="auth-feedback" class="note bad" hidden style="margin-bottom: 16px;" role="alert"></div>

                <form id="login-form" class="auth-form" novalidate>
                    @csrf
                    <div class="fgrid">
                        <x-form-field label="Username" for="login-username" :required="true">
                            <input id="login-username" name="username" type="text" autocomplete="username" placeholder="e.g. deepa.hr">
                        </x-form-field>

                        <x-form-field label="Password" for="login-password" :required="true">
                            <div class="auth-pw-wrap">
                                <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password">
                                <button type="button" class="auth-pw-toggle" data-toggle-pw="#login-password" aria-pressed="false" aria-label="Show password">Show</button>
                            </div>
                        </x-form-field>
                    </div>

                    <button type="submit" class="btn pri auth-submit">Sign in</button>
                </form>

                <div class="auth-security-note">
                    Access is restricted to provisioned Oraiyan Groups staff. Contact your Administrator for account access or password resets.
                </div>

                @if(config('oghire.use_mock'))
                    <div class="auth-mock-box">
                        <strong>Mock Mode Active:</strong> Password is <code class="ep">oghire123</code>.
                        Try <code class="ep">locked</code> (lockout), <code class="ep">reset</code> (forced password change), or <code class="ep">?expired=1</code>.
                    </div>
                @endif
            </div>
        </main>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pages/auth.js') }}"></script>
@endpush
