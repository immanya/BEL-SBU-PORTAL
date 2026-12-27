<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('bel.portal_name') }}</title>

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
<body @auth data-bel-poll-enabled="1" @endauth>
    <a href="#main-content" class="bel-skip-link">Skip to main content</a>

    <div class="bel-app-shell">
        @include('layouts.partials.sidebar')

        <div class="bel-sidebar-backdrop" data-bel-sidebar-backdrop aria-hidden="true"></div>

        <div class="bel-app-main">
            @include('layouts.partials.topbar')

            <main id="main-content" class="bel-content" role="main">
                {{-- Session Flash Messages --}}
                @if (session('success'))
                    <x-bel-alert type="success" :dismissible="true" :autodismiss="5000">{{ session('success') }}</x-bel-alert>
                @endif
                @if (session('error'))
                    <x-bel-alert type="danger" :dismissible="true">{{ session('error') }}</x-bel-alert>
                @endif
                @if (session('warning'))
                    <x-bel-alert type="warning" :dismissible="true">{{ session('warning') }}</x-bel-alert>
                @endif
                @if (session('info'))
                    <x-bel-alert type="info" :dismissible="true" :autodismiss="5000">{{ session('info') }}</x-bel-alert>
                @endif

                @yield('content')
            </main>

            @include('layouts.partials.footer')
        </div>
    </div>

    {{-- 100% Offline Local Scripts --}}
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}" defer></script>
    <script src="{{ asset('js/bel-app.js') }}" defer></script>
    @auth
        <script src="{{ asset('js/bel-poll.js') }}" defer></script>
    @endauth
    @stack('scripts')
</body>
</html>
