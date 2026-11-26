<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'OG Hire') — Oraiyan Groups</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap">

    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body class="app-shell">
    @include('partials.topbar', ['pageTitle' => $pageTitle ?? 'OG Hire'])
    @include('partials.sidebar')
    <div class="scrim" data-act="menu" aria-hidden="true"></div>

    <main class="wrap" id="main">
        @if(config('oghire.use_mock'))
            <div class="mock-banner">
                <span><strong>Frontend Mock Mode:</strong> Displaying isolated mock fixtures. No database or backend persistence is active.</span>
                <span class="mono">TZ: {{ config('oghire.display_timezone') }} · {{ config('oghire.date_format') }}</span>
            </div>
        @endif

        @yield('content')
    </main>

    <x-toast />

    @php
        $authUser = auth()->user();
        if ($authUser && $authUser->is_active) {
            $authUser->loadMissing('role.capabilities');
            $clientUser = [
                'id' => $authUser->public_id,
                'username' => $authUser->username,
                'name' => $authUser->name,
                'role' => $authUser->role?->name,
                'capabilities' => $authUser->capabilities(),
                'force_password_change' => (bool) $authUser->force_password_change,
            ];
        } else {
            $clientUser = null;
        }
    @endphp
    <script>
        window.OGHireConfig = {
            useMock: @json((bool) config('oghire.use_mock')),
            apiBase: @json(config('oghire.api_base')),
            timezone: @json(config('oghire.display_timezone')),
            dateFormat: @json(config('oghire.date_format')),
            currencySymbol: @json(config('oghire.currency_symbol')),
            user: @json($clientUser)
        };
    </script>
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/common/format.js') }}"></script>
    <script src="{{ asset('js/common/toast.js') }}"></script>
    <script src="{{ asset('js/common/validation.js') }}"></script>
    <script src="{{ asset('js/common/capabilities.js') }}"></script>
    <script src="{{ asset('js/common/ajax.js') }}"></script>
    @if(config('oghire.use_mock'))
        <script src="{{ asset('js/mocks/mock-data.js') }}"></script>
        <script src="{{ asset('js/mocks/mock-services.js') }}"></script>
    @endif
    <script src="{{ asset('js/services/api-client.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
