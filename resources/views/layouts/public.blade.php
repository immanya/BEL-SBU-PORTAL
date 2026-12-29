<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BEL Ghaziabad Unit — SBU Project Management Portal')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-tokens.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-base.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-components.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-layout.css') }}?v=5">
</head>
<body class="d-flex flex-column min-vh-100">
    @include('layouts.partials.masthead')

    <!-- Full-Width Horizontal BEL Blue Navigation Bar -->
    <nav class="navbar navbar-expand-lg bel-horizontal-nav" aria-label="Main website navigation">
        <div class="container-xl">
            <button class="bel-navbar-toggler d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#belPublicNav" aria-controls="belPublicNav" aria-expanded="false" aria-label="Toggle menu">
                <i class="bi bi-list me-1"></i> Menu
            </button>
            <div class="collapse navbar-collapse" id="belPublicNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#overview">Ghaziabad Unit</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#sbus">Strategic Business Units</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#modules">Core Modules</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#security">Security</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('foundation.design-system') ? 'active' : '' }}" href="{{ route('foundation.design-system') }}">UI Standards</a></li>
                </ul>
                <ul class="navbar-nav">
                    @auth
                        <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> Workspace Dashboard</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('register') }}"><i class="bi bi-person-plus"></i> Register</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i> Portal Sign In</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main id="mainContent" class="flex-grow-1">@yield('content')</main>

    @include('layouts.partials.footer')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/bel-app.js') }}?v=3"></script>
</body>
</html>
