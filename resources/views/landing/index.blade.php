@extends('layouts.public')

@section('title', 'BEL SBU Project Management Portal — Bharat Electronics Limited')

@section('header')
    <nav class="navbar navbar-expand-lg bel-pub-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('home') }}">
                <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem" width="40" height="40">
                <div class="lh-sm">
                    <div class="fw-bold" style="font-size: 0.98rem; color: var(--bel-navy-900);">BEL SBU Portal</div>
                    <div class="bel-text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.08em;">Ghaziabad Unit &bull; Intranet</div>
                </div>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#belPubNav" aria-controls="belPubNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="belPubNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 my-2 my-lg-0">
                    <li class="nav-item"><a class="bel-pub-navlink" href="#overview">Overview</a></li>
                    <li class="nav-item"><a class="bel-pub-navlink" href="#sbus">SBUs</a></li>
                    <li class="nav-item"><a class="bel-pub-navlink" href="#features">Capabilities</a></li>
                    <li class="nav-item"><a class="bel-pub-navlink" href="#security">Security</a></li>
                    <li class="nav-item"><a class="bel-pub-navlink" href="{{ route('foundation.design-system') }}">Design System</a></li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-bel-primary px-3" href="{{ route('login') }}">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Portal Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
@endsection

@section('content')
    {{-- HERO SECTION --}}
    <section class="bel-hero">
        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 bel-animate-in">
                    <span class="bel-hero-pill">
                        <i class="bi bi-shield-lock-fill text-warning"></i>
                        Offline Internal Intranet Platform
                    </span>

                    <h1 class="bel-hero-title">
                        Unified Project Command for <span>BEL Strategic Business Units</span>
                    </h1>

                    <p class="bel-hero-lead mb-4">
                        A centralised, role-governed enterprise workspace for Bharat Electronics Limited (Ghaziabad Unit) to coordinate departments, projects, milestones, tasks, internal intranet mail, notifications, and audit-ready reporting &mdash; operating completely offline without external cloud dependencies.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="{{ route('login') }}" class="btn bel-btn-gold">
                            <i class="bi bi-shield-check me-1"></i> Sign In with Employee ID
                        </a>
                        <a href="#sbus" class="btn bel-btn-hero-ghost">
                            Explore 6 SBUs <i class="bi bi-arrow-down-right ms-1"></i>
                        </a>
                    </div>

                    <div class="row g-2 g-md-3 pt-2">
                        <div class="col-4">
                            <div class="bel-hero-stat">
                                <div class="fs-4 fw-bold bel-tabular" data-bel-counter="6">6</div>
                                <div class="small text-white-50">Business Units</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bel-hero-stat">
                                <div class="fs-4 fw-bold bel-tabular" data-bel-counter="5">5</div>
                                <div class="small text-white-50">RBAC Roles</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bel-hero-stat">
                                <div class="fs-4 fw-bold bel-tabular" data-bel-counter="100" data-bel-suffix="%">100%</div>
                                <div class="small text-white-50">Offline LAN</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 text-center bel-animate-in" style="animation-delay: 120ms;">
                    <img src="{{ asset('images/bel-hero-radar.svg') }}"
                         alt="BEL Strategic Business Units Intranet Network Visual"
                         class="bel-hero-visual">
                </div>
            </div>
        </div>
    </section>

    {{-- PORTAL INTRODUCTION --}}
    <section class="bel-section bg-white" id="overview">
        <div class="container">
            <div class="row align-items-center g-4 bel-reveal">
                <div class="col-lg-5">
                    <span class="bel-eyebrow"><i class="bi bi-building"></i> Portal Overview</span>
                    <h2 class="display-6 fw-bold mt-2 mb-3">Engineered for Defence-Grade Project Discipline</h2>
                </div>
                <div class="col-lg-7">
                    <p class="text-secondary fs-6 mb-3">
                        The <strong>BEL SBU Project Management Portal</strong> replaces fragmented spreadsheets and email threads with a single structured hierarchy: <strong>SBU &rarr; Department &rarr; Project &rarr; Milestone &rarr; Task</strong>. Every interaction is governed by server-side access controls, strict SBU-level isolation, and immutable audit logging.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="bel-badge bel-badge-navy bel-badge-no-dot"><i class="bi bi-database"></i> 13 Core Relational Tables</span>
                        <span class="bel-badge bel-badge-info bel-badge-no-dot"><i class="bi bi-envelope-paper"></i> Built-in Intranet Mail</span>
                        <span class="bel-badge bel-badge-success bel-badge-no-dot"><i class="bi bi-file-earmark-spreadsheet"></i> CSV Import &amp; Export</span>
                        <span class="bel-badge bel-badge-info bel-badge-no-dot"><i class="bi bi-stopwatch"></i> Server-Recorded Task Timer</span>
                        <span class="bel-badge bel-badge-gold bel-badge-no-dot"><i class="bi bi-hdd-network"></i> Zero External SMTP/CDN</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6 SBU OVERVIEW CARDS --}}
    <section class="bel-section bel-section-muted" id="sbus">
        <div class="container">
            <div class="text-center mx-auto mb-5 bel-reveal" style="max-width: 650px;">
                <span class="bel-eyebrow"><i class="bi bi-diagram-3"></i> Organisational Structure</span>
                <h2 class="fw-bold mt-2 mb-2">Six Strategic Business Units</h2>
                <p class="bel-text-muted mb-0">Database-driven architecture supporting isolated departments, reporting hierarchies, and projects. The final three SBU names remain configurable through the Super Admin interface.</p>
            </div>

            <div class="row g-4 bel-stagger">
                @php
                    $icons = ['bi-broadcast-pin', 'bi-wifi', 'bi-train-front', 'bi-cpu', 'bi-gear-wide-connected', 'bi-layers'];
                @endphp
                @foreach ($sbus as $index => $sbu)
                    @php $editable = !empty($sbu['is_name_editable']); @endphp
                    <div class="col-md-6 col-lg-4">
                        <div class="bel-card bel-card-hover bel-sbu-card {{ $editable ? 'is-configurable' : '' }}">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="bel-sbu-icon"><i class="bi {{ $icons[$index % count($icons)] }}"></i></span>
                                <span class="bel-badge {{ $editable ? 'bel-badge-gold' : 'bel-badge-navy' }} bel-badge-no-dot">
                                    {{ $editable ? 'Configurable' : 'Primary SBU' }}
                                </span>
                            </div>
                            <h3 class="h5 fw-bold mb-1">{{ $sbu['name'] }}</h3>
                            <div class="bel-mono small bel-text-muted mb-2">CODE: {{ $sbu['code'] }}</div>
                            <p class="small text-secondary mb-0">
                                {{ $sbu['description'] ?? 'Dedicated departments, project tracking, milestone timelines, task updates, and SBU-isolated reporting.' }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- PORTAL FEATURES --}}
    <section class="bel-section bg-white" id="features">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5 bel-reveal">
                <div style="max-width: 620px;">
                    <span class="bel-eyebrow"><i class="bi bi-grid"></i> Core Capabilities</span>
                    <h2 class="fw-bold mt-2 mb-0">End-to-End Internal Delivery Suite</h2>
                </div>
                <a href="{{ route('foundation.design-system') }}" class="btn btn-bel-outline">
                    Inspect UI Design System <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-4 bel-reveal">
                @php
                    $features = [
                        ['icon' => 'bi-kanban', 'title' => 'Projects & Milestones', 'text' => 'Track priority, ownership, project membership, milestone dates, and automated completion progress.'],
                        ['icon' => 'bi-list-check', 'title' => 'Task Lifecycle & Subtasks', 'text' => 'Assign tasks with overdue flags, progress logs, comments, secure attachments, and immutable task history.'],
                        ['icon' => 'bi-envelope-paper', 'title' => 'Internal Intranet Mail', 'text' => 'Threaded Inbox, Sent, Drafts, Starred, Trash, To/CC, replies, forwarding, and read receipts without SMTP.'],
                        ['icon' => 'bi-bell', 'title' => 'Smart Notifications', 'text' => 'Alerts for task assignments, status changes, new internal mail, and tasks due within two days.'],
                        ['icon' => 'bi-speedometer2', 'title' => '5 Role-Based Dashboards', 'text' => 'Tailored views with local Chart.js analytics for Super Admin, SBU Admin, HOD, PM, and Employee.'],
                        ['icon' => 'bi-file-earmark-bar-graph', 'title' => 'Reports & CSV Export', 'text' => 'Workload, department performance, status distribution, and overdue reports exported cleanly to CSV.'],
                    ];
                @endphp
                @foreach ($features as $feature)
                    <div class="col-md-6 col-lg-4">
                        <div class="bel-card bel-card-hover bel-feature-tile">
                            <span class="bel-feature-icon"><i class="bi {{ $feature['icon'] }}"></i></span>
                            <h3 class="h6 fw-bold mb-2">{{ $feature['title'] }}</h3>
                            <p class="small text-secondary mb-0">{{ $feature['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECURITY & TECHNOLOGY BAND --}}
    <section class="bel-section bel-section-navy" id="security">
        <div class="container">
            <div class="row align-items-center g-5 bel-reveal">
                <div class="col-lg-5">
                    <span class="bel-hero-pill mb-3"><i class="bi bi-shield-check text-warning"></i> Defence-in-Depth Architecture</span>
                    <h2 class="fw-bold text-white mb-3">Zero-Trust Backend Enforcement &amp; Complete Offline Autonomy</h2>
                    <p class="text-white-50 mb-4">
                        Built strictly with PHP 8.4, Laravel 13 MVC, MySQL/MariaDB, Bootstrap 5, Chart.js, and local WOFF2 fonts. Every permission, SBU boundary, file download, server-recorded task timer, and state mutation is verified server-side.
                    </p>
                    <a href="{{ route('login') }}" class="btn bel-btn-gold">
                        Proceed to Secure Sign In <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        @php
                            $secItems = [
                                ['icon' => 'bi-lock', 'title' => '5-Attempt Lockout', 'desc' => 'Automatic 30-minute lock after consecutive failed logins with audit event capture.'],
                                ['icon' => 'bi-clock-history', 'title' => '30-Min Session Timeout', 'desc' => 'Server-side inactivity expiry, HTTP-only cookies, and session regeneration on auth.'],
                                ['icon' => 'bi-key', 'title' => 'First-Login Policy', 'desc' => 'Forced password change on initial sign-in using strong mixed-character rules.'],
                                ['icon' => 'bi-diagram-2', 'title' => 'SBU & Dept Isolation', 'desc' => 'Strict Policies & Gates prevent cross-SBU access, IDOR, and privilege escalation.'],
                                ['icon' => 'bi-file-lock2', 'title' => 'Authorised File Vault', 'desc' => 'Uploads stored outside public/ and streamed only after Policy authorisation.'],
                                ['icon' => 'bi-journal-text', 'title' => 'Immutable Audit Trail', 'desc' => 'Records actor, action, IP, timestamp, and before/after diffs for compliance review.'],
                            ];
                        @endphp
                        @foreach ($secItems as $sec)
                            <div class="col-sm-6">
                                <div class="bel-sec-card">
                                    <div class="d-flex align-items-center gap-2 mb-2 text-warning">
                                        <i class="bi {{ $sec['icon'] }} fs-5"></i>
                                        <strong class="text-white small">{{ $sec['title'] }}</strong>
                                    </div>
                                    <p class="small text-white-50 mb-0">{{ $sec['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('footer')
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem" width="36" height="36">
                    <div class="fw-bold text-white">BEL SBU Project Management Portal</div>
                </div>
                <p class="small text-white-50 mb-0" style="max-width: 380px;">
                    Bharat Electronics Limited (Ghaziabad Unit) &mdash; Internal offline intranet platform for project governance, collaboration, and audit-compliant reporting.
                </p>
            </div>
            <div class="col-6 col-lg-3">
                <div class="fw-semibold text-white small mb-2 text-uppercase">Navigation</div>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-1">
                    <li><a href="#overview" class="text-white-50 text-decoration-none">Portal Overview</a></li>
                    <li><a href="#sbus" class="text-white-50 text-decoration-none">6 Business Units</a></li>
                    <li><a href="#features" class="text-white-50 text-decoration-none">Capabilities</a></li>
                    <li><a href="{{ route('foundation.design-system') }}" class="text-white-50 text-decoration-none">Design System</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <div class="fw-semibold text-white small mb-2 text-uppercase">Access &amp; Support</div>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-1 text-white-50">
                    <li><a href="{{ route('login') }}" class="text-warning text-decoration-none fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i> Employee Sign In</a></li>
                    <li><a href="{{ route('password.request') }}" class="text-white-50 text-decoration-none"><i class="bi bi-question-circle me-1"></i> Offline Password Reset Request</a></li>
                    <li><i class="bi bi-wifi-off me-1"></i> Local Intranet Only &bull; No External Cloud</li>
                </ul>
            </div>
        </div>
        <div class="pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small text-white-50">
            <span>&copy; {{ date('Y') }} Bharat Electronics Limited (BEL) &mdash; Ghaziabad Unit. Internal Use Only.</span>
            <span>Stack: PHP 8.4 &bull; Laravel 13 &bull; MySQL &bull; Bootstrap 5</span>
        </div>
    </div>
@endsection
