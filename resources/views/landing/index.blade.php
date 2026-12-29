@extends('layouts.public')

@section('title', 'Bharat Electronics Limited — Ghaziabad Unit SBU Portal')

@section('content')
    @php
        $unitBanner = null;
        foreach (['ghaziabad-banner.jpg', 'ghaziabad-banner.png', 'ghaziabad-banner.webp'] as $candidate) {
            if (is_file(public_path('images/' . $candidate))) {
                $unitBanner = asset('images/' . $candidate);
                break;
            }
        }
    @endphp

    <!-- Classic Full-Width Corporate PSU Carousel Banner (bel-india.in UI/UX) -->
    <section id="belHeroCarousel" class="carousel slide border-bottom border-3" style="border-color: var(--bel-cerulean) !important;" data-bs-ride="false">
        <div class="carousel-indicators mb-2">
            <button type="button" data-bs-target="#belHeroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#belHeroCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#belHeroCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>

        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="bel-carousel-slide" @if($unitBanner) style="background: linear-gradient(100deg, rgba(7,31,58,0.88) 0%, rgba(12,58,102,0.78) 60%, rgba(0,119,182,0.72) 100%), url('{{ $unitBanner }}') center/cover no-repeat;" @endif>
                    <div class="container-xl">
                        <div class="row align-items-center g-4">
                            <div class="col-lg-8">
                                <div class="bel-unit-eyebrow">Manufacturing Units &bull; {{ config('bel.psu_label') }}</div>
                                <h1 class="fw-bold text-white mb-2" style="font-size: 30px;">Ghaziabad Unit &mdash; SBU Project Management Portal</h1>
                                <p style="color: #E2EEF9; max-width: 680px;">{{ config('bel.unit_address') }}. Centralised offline intranet platform uniting Strategic Business Units for projects, milestones, tasks, internal mail, and reporting.</p>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <a href="{{ route('login') }}" class="btn btn-bel-primary px-4"><i class="bi bi-box-arrow-in-right me-1"></i> Portal Sign In</a>
                                    <a href="#sbus" class="btn btn-outline-light px-4">Explore 6 SBUs</a>
                                </div>
                            </div>
                            <div class="col-lg-4 d-none d-lg-block text-end">
                                <svg width="260" height="140" viewBox="0 0 260 140" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ghaziabad Unit SBU overview graphic">
                                    <rect x="1" y="1" width="258" height="138" rx="3" fill="rgba(255,255,255,0.06)" stroke="rgba(255,255,255,0.22)"/>
                                    <circle cx="82" cy="70" r="44" fill="none" stroke="#00AEEF" stroke-opacity="0.45" stroke-width="1.2"/>
                                    <circle cx="82" cy="70" r="28" fill="none" stroke="#00AEEF" stroke-opacity="0.7" stroke-width="1.2" stroke-dasharray="4 3"/>
                                    <line x1="82" y1="70" x2="114" y2="42" stroke="#00AEEF" stroke-width="2"/>
                                    <circle cx="82" cy="70" r="4" fill="#00AEEF"/>
                                    <text x="144" y="48" fill="#7AD6FA" font-family="Segoe UI, Arial" font-size="10" font-weight="700">6 ACTIVE SBUs</text>
                                    <text x="144" y="66" fill="#FFFFFF" font-family="Segoe UI, Arial" font-size="11">Radar • Antenna</text>
                                    <text x="144" y="82" fill="#FFFFFF" font-family="Segoe UI, Arial" font-size="11">Train &amp; Metro</text>
                                    <text x="144" y="98" fill="#CBD9E8" font-family="Segoe UI, Arial" font-size="10">NCS/C4I • Satcom • PCB</text>
                                    <rect x="144" y="110" width="88" height="3" fill="#00AEEF"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="carousel-item">
                <div class="bel-carousel-slide is-slate">
                    <div class="container-xl">
                        <div class="bel-unit-eyebrow">Security &amp; Governance</div>
                        <h2 class="fw-bold text-white mb-2" style="font-size: 28px;">Strict Role-Based Access &amp; SBU Isolation</h2>
                        <p style="color: #E2EEF9; max-width: 720px;">Five server-enforced roles (Super Admin, SBU Admin, HOD, Project Manager, Employee), 5-attempt lockout, 30-minute idle timeout, private file vault outside <code>public/</code>, and immutable audit logs.</p>
                        <div class="mt-3"><a href="#security" class="btn btn-light btn-sm px-3 fw-semibold">View Security Architecture</a></div>
                    </div>
                </div>
            </div>

            <div class="carousel-item">
                <div class="bel-carousel-slide">
                    <div class="container-xl">
                        <div class="bel-unit-eyebrow">Offline Operations</div>
                        <h2 class="fw-bold text-white mb-2" style="font-size: 28px;">Zero External Cloud &bull; Internal Mail &amp; Server Timer</h2>
                        <p style="color: #E2EEF9; max-width: 720px;">Complete intranet collaboration with zero SMTP dependencies, anti-cheat server-recorded task timers (<code>task_time_logs</code>), and formula-safe CSV reporting exports.</p>
                        <div class="mt-3"><a href="#modules" class="btn btn-light btn-sm px-3 fw-semibold">Explore Core Modules</a></div>
                    </div>
                </div>
            </div>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#belHeroCarousel" data-bs-slide="prev" style="width: 48px;">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#belHeroCarousel" data-bs-slide="next" style="width: 48px;">
            <span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Next</span>
        </button>
    </section>

    <!-- Classic bel-india.in Quick-Access Icon Bar -->
    <section class="bel-quick-strip" aria-label="Quick portal shortcuts">
        <div class="container-xl px-0 px-sm-3">
            <div class="row g-0 row-cols-2 row-cols-md-3 row-cols-lg-6">
                <div class="col"><a href="{{ route('login') }}" class="bel-quick-tile"><i class="bi bi-box-arrow-in-right"></i><span>Employee Sign In</span></a></div>
                <div class="col"><a href="{{ route('register') }}" class="bel-quick-tile"><i class="bi bi-person-plus"></i><span>Account Request</span></a></div>
                <div class="col"><a href="{{ route('password.request') }}" class="bel-quick-tile"><i class="bi bi-key"></i><span>Password Reset</span></a></div>
                <div class="col"><a href="{{ auth()->check() ? route('projects.index') : route('login') }}" class="bel-quick-tile"><i class="bi bi-folder2-open"></i><span>SBU Projects</span></a></div>
                <div class="col"><a href="{{ auth()->check() ? route('tasks.index') : route('login') }}" class="bel-quick-tile"><i class="bi bi-clock-history"></i><span>Tasks &amp; Timer</span></a></div>
                <div class="col"><a href="{{ auth()->check() ? route('mail.index') : route('login') }}" class="bel-quick-tile border-end-0"><i class="bi bi-envelope"></i><span>Internal Mail</span></a></div>
            </div>
        </div>
    </section>

    <!-- Breadcrumb Bar -->
    <div class="bel-breadcrumb-bar">
        <div class="container-xl d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <a href="{{ route('home') }}">Home</a>
                <span class="mx-1">&rsaquo;</span>
                <span>Manufacturing Units</span>
                <span class="mx-1">&rsaquo;</span>
                <span class="fw-semibold text-dark">Ghaziabad Unit &mdash; SBU Portal</span>
            </div>
            <div class="small bel-mono text-muted">
                <i class="bi bi-wifi-off me-1"></i> Offline LAN Ready
            </div>
        </div>
    </div>

    <!-- Main Institutional 2-Column Content (bel-india.in Structure) -->
    <div class="bel-portal-main">
        <div class="container-xl">
            <div class="bel-ticker-bar mb-4 flex-wrap flex-md-nowrap">
                <span class="bel-ticker-label flex-shrink-0"><i class="bi bi-megaphone me-1"></i> Notice</span>
                <span class="flex-grow-1 small">Authorised intranet access only. Self-registered accounts remain inactive until verified and approved by an SBU or Super Administrator inside Organisation Management.</span>
                <a href="{{ route('login') }}" class="fw-semibold text-decoration-none text-nowrap flex-shrink-0 small">Sign In &rsaquo;</a>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="bel-card mb-4" id="overview">
                        <div class="bel-card-body">
                            <h2 class="bel-section-heading">Discover Ghaziabad Unit Portal</h2>
                            <p class="mb-2">
                                The <strong>BEL SBU Project Management Portal</strong> supports structured project tracking, task accountability, internal messaging, and audit-compliant reporting across six Strategic Business Units aligned with the Ghaziabad Unit (Site IV, Sahibabad Industrial Area, Ghaziabad).
                            </p>
                            <p class="small bel-text-muted mb-0">
                                Demo Notice: Non-confidential sample records are used for demonstration. An optional unit banner image may be placed in <code>public/images/ghaziabad-banner.jpg</code>.
                            </p>
                        </div>
                    </div>

                    <div class="mb-4" id="sbus">
                        <h2 class="bel-section-heading">What We Manage &mdash; 6 Strategic Business Units</h2>
                        <div class="row g-3">
                            @foreach ($sbus as $sbu)
                                <div class="col-md-6">
                                    <div class="bel-sbu-card">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="bel-badge bel-badge-info bel-mono">{{ data_get($sbu, 'code') }}</span>
                                            <span class="bel-badge {{ data_get($sbu, 'is_name_editable') ? 'bel-badge-neutral' : 'bel-badge-success' }}">
                                                {{ data_get($sbu, 'is_name_editable') ? 'Configurable' : 'Active' }}
                                            </span>
                                        </div>
                                        <h3 class="h6 fw-bold mb-1">{{ data_get($sbu, 'name') }}</h3>
                                        <p class="small bel-text-secondary mb-0">{{ data_get($sbu, 'description') ?: 'Isolated SBU workspace with role-based project and task management.' }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="bel-card mb-4" id="modules">
                        <div class="bel-card-body">
                            <h2 class="bel-section-heading">Core Application Modules</h2>
                            <div class="bel-table-wrap">
                                <table class="bel-table">
                                    <thead><tr><th style="width: 34%;">Module</th><th>Functional Scope</th></tr></thead>
                                    <tbody>
                                        <tr><td class="fw-semibold">Organisation Management</td><td>6 SBUs (3 renameable), departments, employees, CSV import &amp; pending sign-up approval queue.</td></tr>
                                        <tr><td class="fw-semibold">Projects &amp; Milestones</td><td>SBU/department-scoped projects, team members, priority tracking &amp; milestone timelines.</td></tr>
                                        <tr><td class="fw-semibold">Tasks &amp; Server Timer</td><td>Task assignments, updates, private attachments &amp; server-recorded <code>task_time_logs</code>.</td></tr>
                                        <tr><td class="fw-semibold">Internal Intranet Mail</td><td>Offline Inbox, Sent, Drafts, Starred, Trash, threads &amp; attachments (zero SMTP).</td></tr>
                                        <tr><td class="fw-semibold">Notifications &amp; Reports</td><td>Poll-safe live alerts plus project, task, workload, overdue &amp; formula-safe CSV exports.</td></tr>
                                        <tr><td class="fw-semibold">Audit Logs &amp; Security</td><td>Immutable logs, dynamic role-permission matrix, lockout &amp; active session force-logout.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="bel-card" id="security">
                        <div class="bel-card-body">
                            <h2 class="bel-section-heading">Security &amp; Governance Highlights</h2>
                            <div class="row g-2 small">
                                <div class="col-md-6"><i class="bi bi-check-square text-primary me-1"></i> Server-side RBAC (5 roles, Laravel Policies)</div>
                                <div class="col-md-6"><i class="bi bi-check-square text-primary me-1"></i> Strict SBU &amp; department isolation (IDOR 403)</div>
                                <div class="col-md-6"><i class="bi bi-check-square text-primary me-1"></i> {{ config('bel.security.max_failed_login_attempts', 5) }}-attempt lockout ({{ config('bel.security.lockout_minutes', 15) }} min default)</div>
                                <div class="col-md-6"><i class="bi bi-check-square text-primary me-1"></i> 30-min inactivity session timeout</div>
                                <div class="col-md-6"><i class="bi bi-check-square text-primary me-1"></i> Private file vault outside <code>public/</code> (SHA-256)</div>
                                <div class="col-md-6"><i class="bi bi-check-square text-primary me-1"></i> Immutable <code>audit_logs</code> &amp; CSP <code>'self'</code></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right PSU Sidebar -->
                <div class="col-lg-4">
                    <div class="bel-quick-box">
                        <div class="bel-quick-box-head">Quick Links</div>
                        <ul class="bel-quick-list">
                            @auth
                                <li><a href="{{ route('dashboard') }}"><span><i class="bi bi-speedometer2 me-2 text-primary"></i>Workspace Dashboard</span><i class="bi bi-chevron-right small"></i></a></li>
                                <li><a href="{{ route('projects.index') }}"><span><i class="bi bi-folder2-open me-2 text-primary"></i>Projects Directory</span><i class="bi bi-chevron-right small"></i></a></li>
                                <li><a href="{{ route('tasks.index') }}"><span><i class="bi bi-check2-square me-2 text-primary"></i>Tasks &amp; Timer</span><i class="bi bi-chevron-right small"></i></a></li>
                                <li><a href="{{ route('profile.show') }}"><span><i class="bi bi-person-circle me-2 text-primary"></i>My Profile</span><i class="bi bi-chevron-right small"></i></a></li>
                            @else
                                <li><a href="{{ route('login') }}"><span><i class="bi bi-box-arrow-in-right me-2 text-primary"></i>Employee Sign In</span><i class="bi bi-chevron-right small"></i></a></li>
                                <li><a href="{{ route('register') }}"><span><i class="bi bi-person-plus me-2 text-primary"></i>Request Account (Sign Up)</span><i class="bi bi-chevron-right small"></i></a></li>
                                <li><a href="{{ route('password.request') }}"><span><i class="bi bi-key me-2 text-primary"></i>Forgot / Reset Password</span><i class="bi bi-chevron-right small"></i></a></li>
                            @endauth
                            <li><a href="{{ route('foundation.design-system') }}"><span><i class="bi bi-palette2 me-2 text-primary"></i>UI Standards</span><i class="bi bi-chevron-right small"></i></a></li>
                            <li><a href="{{ route('foundation.health') }}"><span><i class="bi bi-activity me-2 text-primary"></i>System Readiness</span><i class="bi bi-chevron-right small"></i></a></li>
                        </ul>
                    </div>

                    <div class="bel-quick-box">
                        <div class="bel-quick-box-head">Unit Address</div>
                        <div class="p-3 small">
                            <div class="fw-bold mb-1" style="color: #0B2545;">Bharat Electronics Limited</div>
                            <div class="bel-text-secondary mb-2">
                                Ghaziabad Unit<br>
                                Site IV, Sahibabad Industrial Area<br>
                                Ghaziabad &ndash; 201010, Uttar Pradesh, India
                            </div>
                            <div class="border-top pt-2 bel-text-muted">
                                <strong>Environment:</strong> Offline Intranet<br>
                                <strong>Active SBUs:</strong> {{ $sbus->count() }}
                            </div>
                        </div>
                    </div>

                    @if (config('bel.demo_mode'))
                        <div class="bel-quick-box">
                            <div class="bel-quick-box-head">Demo Evaluation Access</div>
                            <div class="p-3 small">
                                <p class="bel-text-secondary mb-2">Local demo data mode active (fictional non-confidential accounts).</p>
                                <div class="d-flex justify-content-between border-bottom py-1"><span>Super Admin</span><code class="bel-mono">BEL-SA-001</code></div>
                                <div class="d-flex justify-content-between border-bottom py-1"><span>SBU Admin</span><code class="bel-mono">BEL-RDR-002</code></div>
                                <div class="d-flex justify-content-between border-bottom py-1"><span>HOD</span><code class="bel-mono">BEL-RDR-003</code></div>
                                <div class="d-flex justify-content-between border-bottom py-1"><span>Project Mgr</span><code class="bel-mono">BEL-RDR-004</code></div>
                                <div class="d-flex justify-content-between py-1"><span>Employee</span><code class="bel-mono">BEL-RDR-101</code></div>
                                <div class="mt-2 bel-text-muted">Password: <code>{{ config('bel.demo_password') }}</code></div>
                                <a href="{{ route('login') }}" class="btn btn-bel-primary btn-sm w-100 mt-2">Go to Sign In</a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
