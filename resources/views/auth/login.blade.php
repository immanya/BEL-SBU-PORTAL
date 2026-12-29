@extends('layouts.auth')

@section('title', 'Sign In')

@section('brand-panel')
    <div>
        @include('layouts.partials.auth-brand-logo', ['subtitle' => 'Ghaziabad Unit • Intranet'])

        <h1 class="h3 fw-bold text-white mb-2">Authorised Intranet Sign In</h1>
        <p class="small mb-4" style="color: #C7D7E8;">
            Access your Strategic Business Unit workspace, projects, milestones, tasks, internal mail, and reports.
        </p>

        <div class="d-flex flex-column gap-2">
            <div class="bel-auth-feature">
                <i class="bi bi-shield-lock" style="color: var(--bel-cerulean);"></i>
                <div class="small">
                    <div class="fw-semibold text-white">{{ config('bel.security.max_failed_login_attempts', 5) }}-Attempt Lockout</div>
                    <div style="color: #B6C9DE;">Locks for {{ config('bel.security.lockout_minutes', 15) }} minutes after repeated failures.</div>
                </div>
            </div>
            <div class="bel-auth-feature">
                <i class="bi bi-clock-history" style="color: var(--bel-cerulean);"></i>
                <div class="small">
                    <div class="fw-semibold text-white">30-Minute Session Timeout</div>
                    <div style="color: #B6C9DE;">Automatic expiry protects unattended intranet terminals.</div>
                </div>
            </div>
            <div class="bel-auth-feature">
                <i class="bi bi-journal-check" style="color: var(--bel-cerulean);"></i>
                <div class="small">
                    <div class="fw-semibold text-white">Audited Sign-In Activity</div>
                    <div style="color: #B6C9DE;">Every login, lockout, and password update is logged immutably.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="pt-3 mt-4 border-top border-white border-opacity-10 small d-flex justify-content-between" style="color: #9BB7D4;">
        <span>&copy; {{ date('Y') }} BEL</span>
        <span><i class="bi bi-wifi-off me-1"></i> Offline Mode</span>
    </div>
@endsection

@section('content')
    <div class="mb-3">
        <a href="{{ route('home') }}" class="small text-decoration-none bel-text-muted d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Back to Home
        </a>
        <h2 class="h4 fw-bold mb-1">Sign in to your account</h2>
        <p class="small bel-text-muted mb-0">Enter your Employee ID and password.</p>
    </div>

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
        <x-bel-alert type="danger">{{ $errors->first() }}</x-bel-alert>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="employee_id" class="bel-form-label">Employee ID</label>
            <input id="employee_id" name="employee_id" type="text" value="{{ old('employee_id') }}"
                   class="form-control bel-input @error('employee_id') is-invalid @enderror"
                   placeholder="e.g., BEL-SA-001" autocomplete="username" required>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="bel-form-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">Forgot password?</a>
            </div>
            <div class="input-group">
                <input id="password" name="password" type="password"
                       class="form-control bel-input @error('password') is-invalid @enderror"
                       placeholder="Enter password" autocomplete="current-password" required>
                <button type="button" class="btn btn-bel-outline" data-bel-toggle-password="password" aria-label="Show or hide password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
            </button>
        </div>
    </form>

    <div class="text-center mt-3 small bel-text-secondary">
        New employee? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Request an account</a>
    </div>

    @if (config('bel.demo_mode'))
        <div class="mt-3 p-3 border rounded" style="background: var(--bel-surface-alt); border-color: var(--bel-border) !important;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-bold" style="color: var(--bel-navy-900);"><i class="bi bi-person-lines-fill text-primary me-1"></i> Demo Credentials</span>
                <span class="bel-mono small bel-text-muted">Pwd: <strong>{{ config('bel.demo_password') }}</strong></span>
            </div>
            <div class="d-flex flex-wrap gap-1">
                @foreach ([
                    ['BEL-SA-001', 'Super Admin'],
                    ['BEL-RDR-002', 'SBU Admin'],
                    ['BEL-RDR-003', 'HOD'],
                    ['BEL-RDR-004', 'Project Mgr'],
                    ['BEL-RDR-101', 'Employee'],
                ] as [$id, $label])
                    <button type="button" class="btn btn-bel-outline btn-sm py-1 px-2" style="font-size: 11.5px;"
                            onclick="document.getElementById('employee_id').value='{{ $id }}';document.getElementById('password').value='{{ config('bel.demo_password') }}';">
                        {{ $label }} <span class="bel-mono opacity-75">({{ $id }})</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
@endsection
