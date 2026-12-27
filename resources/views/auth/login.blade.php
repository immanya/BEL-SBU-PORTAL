@extends('layouts.auth')

@section('title', 'Secure Sign In')

@section('brand-panel')
    <div class="bel-auth-brand-content">
        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-5">
            <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem" width="44" height="44">
            <div class="lh-sm">
                <div class="fw-bold fs-5">BEL SBU Portal</div>
                <div class="small text-white-50 text-uppercase" style="letter-spacing: 0.08em;">Ghaziabad Unit &bull; Intranet</div>
            </div>
        </a>

        <h1 class="display-6 fw-bold text-white mb-3">
            Authorised Intranet Access
        </h1>
        <p class="text-white-50 mb-4" style="max-width: 440px;">
            Sign in with your assigned BEL Employee ID to access your SBU workspace, projects, milestones, tasks, and internal intranet mail.
        </p>

        <div class="d-flex flex-column gap-3" style="max-width: 460px;">
            <div class="bel-auth-feature">
                <i class="bi bi-shield-lock text-warning fs-5"></i>
                <div class="small">
                    <div class="fw-semibold text-white">{{ config('bel.security.max_failed_login_attempts', 5) }}-Attempt Lockout Protection</div>
                    <div class="text-white-50">Accounts auto-lock for {{ config('bel.security.lockout_minutes', 15) }} minutes after {{ config('bel.security.max_failed_login_attempts', 5) }} consecutive failed logins.</div>
                </div>
            </div>
            <div class="bel-auth-feature">
                <i class="bi bi-clock-history text-info fs-5"></i>
                <div class="small">
                    <div class="fw-semibold text-white">30-Minute Session Timeout</div>
                    <div class="text-white-50">Automatic server-side expiry protects unattended intranet workstations.</div>
                </div>
            </div>
            <div class="bel-auth-feature">
                <i class="bi bi-journal-check text-success fs-5"></i>
                <div class="small">
                    <div class="fw-semibold text-white">Audited Sign-In Activity</div>
                    <div class="text-white-50">Every login, logout, lockout, and password change is recorded securely.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="bel-auth-brand-content pt-4 mt-4 border-top border-white border-opacity-10 small text-white-50 d-flex justify-content-between flex-wrap gap-2">
        <span>&copy; {{ date('Y') }} Bharat Electronics Limited</span>
        <span><i class="bi bi-wifi-off me-1"></i> Offline LAN Mode</span>
    </div>
@endsection

@section('content')
    <div class="mb-4">
        <a href="{{ route('home') }}" class="small text-decoration-none text-secondary d-inline-flex align-items-center gap-1 mb-3">
            <i class="bi bi-arrow-left"></i> Back to Portal Home
        </a>
        <h2 class="h4 fw-bold mb-1">Sign in to your account</h2>
        <p class="small bel-text-muted mb-0">Enter your Employee ID and password to continue.</p>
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
        <x-bel-alert type="danger">
            {{ $errors->first() }}
        </x-bel-alert>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="employee_id" class="bel-form-label">Employee ID</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-secondary"><i class="bi bi-person-badge"></i></span>
                <input id="employee_id"
                       name="employee_id"
                       type="text"
                       value="{{ old('employee_id') }}"
                       class="form-control bel-input border-start-0 @error('employee_id') is-invalid @enderror"
                       placeholder="e.g., BEL-RDR-101"
                       autocomplete="username"
                       required
                       autofocus>
            </div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="bel-form-label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none fw-medium">Forgot password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0 text-secondary"><i class="bi bi-key"></i></span>
                <input id="password"
                       name="password"
                       type="password"
                       class="form-control bel-input border-start-0 @error('password') is-invalid @enderror"
                       placeholder="Enter your password"
                       autocomplete="current-password"
                       required>
                <button type="button"
                        class="btn btn-bel-outline"
                        data-bel-toggle-password="password"
                        aria-label="Show or hide password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In Securely
            </button>
        </div>
    </form>

    <div class="text-center mt-3 small text-secondary">
        New employee?
        <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Request an account (Sign Up)</a>
    </div>

    <div class="mt-4 p-3 rounded-3 border bg-light small text-secondary">
        <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle text-primary me-1"></i> Security Notice</div>
        Authorised personnel only. Persistent &ldquo;Remember Me&rdquo; sessions are disabled on intranet terminals. First-time users will be prompted to set a new password immediately after signing in.
    </div>
@endsection
