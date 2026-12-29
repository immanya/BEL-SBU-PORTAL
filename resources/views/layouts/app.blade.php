<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') — BEL SBU Portal</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bel-tokens.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-base.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-components.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('css/bel-layout.css') }}?v=5">
</head>
<body class="d-flex flex-column min-vh-100" data-poll-interval="{{ config('bel.polling.interval_seconds', 30) }}" data-notif-poll-url="{{ route('notifications.poll') }}" data-mail-poll-url="{{ route('mail.unread-count') }}" data-poll-header="{{ config('bel.polling.header_flag', 'X-BEL-Background-Poll') }}">
    @include('layouts.partials.masthead')

    <!-- Full-Width Horizontal BEL Blue Workspace Navigation Bar (matches bel-india.in) -->
    <nav class="navbar navbar-expand-lg bel-horizontal-nav" aria-label="Workspace navigation">
        <div class="container-xl">
            <button class="bel-navbar-toggler d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#belWorkspaceNav" aria-controls="belWorkspaceNav" aria-expanded="false" aria-label="Toggle workspace menu">
                <i class="bi bi-list me-1"></i> Portal Menu
            </button>

            <div class="collapse navbar-collapse" id="belWorkspaceNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    @auth
                        @if (auth()->user()->hasRole('super_admin', 'sbu_admin'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('organisation.*') ? 'active' : '' }}" href="{{ route('organisation.index') }}">
                                    <i class="bi bi-diagram-3"></i> Organisation
                                </a>
                            </li>
                        @endif
                    @endauth
                    @auth
                        @if (auth()->user()->hasRole('employee'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">
                                    <i class="bi bi-folder2-open"></i> My Projects
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}" href="{{ route('tasks.index') }}">
                                    <i class="bi bi-check2-square"></i> My Tasks &amp; Timer
                                </a>
                            </li>
                        @else
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle {{ request()->routeIs('projects.*', 'milestones.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-folder2-open"></i> Projects
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}"><i class="bi bi-folder2 me-2"></i>All Projects</a></li>
                                    <li><a class="dropdown-item {{ request()->routeIs('milestones.*') ? 'active' : '' }}" href="{{ route('milestones.index') }}"><i class="bi bi-flag me-2"></i>Milestones Timeline</a></li>
                                </ul>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}" href="{{ route('tasks.index') }}">
                                    <i class="bi bi-check2-square"></i> Tasks &amp; Timer
                                </a>
                            </li>
                        @endif
                    @endauth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('mail.*') ? 'active' : '' }}" href="{{ route('mail.index') }}">
                            <i class="bi bi-envelope"></i> Mail
                            <span class="bel-nav-count is-blue" id="topbarMailBadge" style="display:none;">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                            <i class="bi bi-bell"></i> Alerts
                            <span class="bel-nav-count" id="topbarNotifBadge" style="display:none;">0</span>
                        </a>
                    </li>
                    @auth
                        @unless (auth()->user()->hasRole('employee'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                                    <i class="bi bi-file-earmark-spreadsheet"></i> Reports
                                </a>
                            </li>
                        @endunless
                    @endauth
                    @auth
                        @if (auth()->user()->hasRole('super_admin', 'sbu_admin'))
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle {{ request()->routeIs('audit-logs.*', 'settings.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-shield-check"></i> Governance
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" href="{{ route('audit-logs.page') }}"><i class="bi bi-journal-text me-2"></i>Audit Logs</a></li>
                                    @if (auth()->user()->hasRole('super_admin'))
                                        <li><a class="dropdown-item {{ request()->routeIs('settings.page') ? 'active' : '' }}" href="{{ route('settings.page') }}"><i class="bi bi-sliders me-2"></i>Security Settings</a></li>
                                        <li><a class="dropdown-item {{ request()->routeIs('settings.permissions') ? 'active' : '' }}" href="{{ route('settings.permissions') }}"><i class="bi bi-ui-checks me-2"></i>Permissions &amp; Access</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                    @endauth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}">
                            <i class="bi bi-person-circle"></i> Profile
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav d-none d-xl-flex align-items-center">
                    <li class="nav-item">
                        <span class="nav-link pe-2" style="border-right:0; font-size:12px; font-weight:500; opacity:0.9;">
                            @if (config('bel.demo_mode'))
                                <i class="bi bi-info-circle"></i> Demo Mode
                            @else
                                <i class="bi bi-lock"></i> Intranet Secured
                            @endif
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Classic Institutional Breadcrumb Bar -->
    <div class="bel-breadcrumb-bar">
        <div class="container-xl d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <a href="{{ route('home') }}">Home</a>
                <span class="mx-1">&rsaquo;</span>
                <a href="{{ route('dashboard') }}">Ghaziabad Unit Portal</a>
                <span class="mx-1">&rsaquo;</span>
                <span class="fw-semibold text-dark">@yield('title', 'Workspace')</span>
            </div>
            <div class="small bel-mono text-muted">
                Session Timeout: {{ config('bel.security.session_timeout_minutes', 30) }} min &bull; {{ auth()->user()?->sbu?->name ?? 'All SBUs' }}
            </div>
        </div>
    </div>

    <main id="mainContent" class="bel-portal-main flex-grow-1">
        <div class="container-xl">
            @if (session('success'))
                <x-bel-alert type="success" :dismissible="true">{{ session('success') }}</x-bel-alert>
            @endif
            @if (session('warning'))
                <x-bel-alert type="warning" :dismissible="true">{{ session('warning') }}</x-bel-alert>
            @endif
            @if (session('info'))
                <x-bel-alert type="info" :dismissible="true">{{ session('info') }}</x-bel-alert>
            @endif
            @if (session('error'))
                <x-bel-alert type="danger" :dismissible="true">{{ session('error') }}</x-bel-alert>
            @endif
            @if ($errors->any())
                <x-bel-alert type="danger">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-bel-alert>
            @endif

            @yield('content')
        </div>
    </main>

    @include('layouts.partials.footer')

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/bel-app.js') }}?v=3"></script>
    @auth
        <script src="{{ asset('js/bel-poll.js') }}"></script>
    @endauth
    @stack('scripts')
</body>
</html>
