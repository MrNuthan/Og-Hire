<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In — OG Hire')</title>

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
<body class="@yield('body_class')">
    @hasSection('full_bleed')
        @yield('full_bleed')
    @else
        <main class="guest-shell">
            <div class="guest-card">
                <div class="guest-brand">
                    <span class="mark">OG Hire</span>
                    <span class="org">Oraiyan Groups</span>
                </div>
                @yield('content')
            </div>
        </main>
    @endif

    <x-toast />

    <script>
        window.OGHireConfig = {
            useMock: @json((bool) config('oghire.use_mock')),
            apiBase: @json(config('oghire.api_base'))
        };
    </script>
    <script src="{{ asset('vendor/jquery/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('js/common/format.js') }}"></script>
    <script src="{{ asset('js/common/toast.js') }}"></script>
    <script src="{{ asset('js/common/validation.js') }}"></script>
    <script src="{{ asset('js/common/capabilities.js') }}"></script>
    <script src="{{ asset('js/common/ajax.js') }}"></script>
    <script src="{{ asset('js/mocks/mock-data.js') }}"></script>
    <script src="{{ asset('js/mocks/mock-services.js') }}"></script>
    <script src="{{ asset('js/services/api-client.js') }}"></script>
    @stack('scripts')
</body>
</html>
