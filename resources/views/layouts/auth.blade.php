<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — BEL SBU Portal</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-tokens.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-base.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-components.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-layout.css') }}?v=5">
</head>
<body class="d-flex flex-column min-vh-100">
    @include('layouts.partials.masthead')

    <nav class="navbar bel-horizontal-nav">
        <div class="container-xl">
            <ul class="navbar-nav flex-row">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i> Sign In</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('register') ? 'active' : '' }}" href="{{ route('register') }}"><i class="bi bi-person-plus"></i> Register</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('password.request', 'password.reset') ? 'active' : '' }}" href="{{ route('password.request') }}"><i class="bi bi-key"></i> Password Recovery</a></li>
            </ul>
        </div>
    </nav>

    <main id="mainContent" class="flex-grow-1 d-flex align-items-center justify-content-center px-3 py-4" style="background: #F4F7FA;">
        <div class="bel-auth-grid">
            <div class="bel-auth-brand">
                @yield('brand-panel')
            </div>
            <div class="bel-auth-form-pane">
                @yield('content')
            </div>
        </div>
    </main>

    @include('layouts.partials.footer')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/bel-app.js') }}?v=3"></script>
</body>
</html>
