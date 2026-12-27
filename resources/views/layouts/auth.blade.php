<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ config('bel.portal_name') }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-animations.css') }}">
    @stack('styles')
</head>
<body>
    <div class="bel-auth-shell">
        <aside class="bel-auth-brand-panel">
            @yield('brand-panel')
        </aside>

        <main class="bel-auth-form-panel" role="main">
            <div class="bel-auth-card bel-animate-in">
                @yield('content')
            </div>
        </main>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('js/bel-app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
