<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('bel.portal_name'))</title>

    {{-- 100% Offline Local Vendor Stylesheets --}}
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">

    {{-- BEL Corporate Design System --}}
    <link rel="stylesheet" href="{{ asset('css/bel-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-animations.css') }}">

    @stack('styles')
</head>
<body class="bg-white">
    <a href="#main-content" class="bel-skip-link">Skip to main content</a>

    <div class="bel-top-strip">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-shield-check me-1"></i> {{ config('bel.organisation') }} &mdash; {{ config('bel.unit') }}</span>
            <span><i class="bi bi-hdd-network me-1"></i> {{ config('bel.environment_label') }}</span>
        </div>
    </div>

    <header class="bel-public-nav">
        @yield('header')
    </header>

    <main id="main-content" role="main">
        @yield('content')
    </main>

    <footer class="bel-public-footer">
        @yield('footer')
    </footer>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('js/bel-app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
