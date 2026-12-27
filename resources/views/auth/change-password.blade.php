@extends('layouts.auth')

@section('title', 'Update Password')

@section('brand-panel')
    <div class="bel-auth-brand-content">
        <div class="d-inline-flex align-items-center gap-2 text-white mb-5">
            <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem" width="44" height="44">
            <div class="lh-sm">
                <div class="fw-bold fs-5">BEL SBU Portal</div>
                <div class="small text-white-50 text-uppercase">Security Compliance</div>
            </div>
        </div>
        <h1 class="display-6 fw-bold text-white mb-3">Set Your Permanent Password</h1>
        <p class="text-white-50" style="max-width: 440px;">
            First-login and post-reset accounts must choose a strong unique password before accessing SBU projects, tasks, or internal mail.
        </p>
    </div>
    <div class="bel-auth-brand-content small text-white-50">
        Passwords are hashed securely on the server using Laravel bcrypt.
    </div>
@endsection

@section('content')
    <div class="mb-4">
        <span class="bel-badge bel-badge-warning mb-2">Mandatory Security Step</span>
        <h2 class="h4 fw-bold mb-1">Change Your Password</h2>
        <p class="small bel-text-muted mb-0">Minimum {{ config('bel.security.password_min_length', 10) }} characters with upper, lower, number, and symbol.</p>
    </div>

    @if (session('warning'))
        <x-bel-alert type="warning">{{ session('warning') }}</x-bel-alert>
    @endif
    @if ($errors->any())
        <x-bel-alert type="danger">{{ $errors->first() }}</x-bel-alert>
    @endif

    <form method="POST" action="{{ route('password.change.update') }}">
        @csrf
        <div class="mb-3">
            <label for="current_password" class="bel-form-label">Current / Temporary Password</label>
            <div class="input-group">
                <input id="current_password" name="current_password" type="password" class="form-control bel-input" required>
                <button type="button" class="btn btn-bel-outline" data-bel-toggle-password="current_password" aria-label="Toggle password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="mb-3">
            <label for="new_password" class="bel-form-label">New Password</label>
            <div class="input-group">
                <input id="new_password" name="password" type="password" class="form-control bel-input" data-bel-strength-target="pwdStrength" required>
                <button type="button" class="btn btn-bel-outline" data-bel-toggle-password="new_password" aria-label="Toggle password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <div class="bel-strength-meter mt-2"><div class="bel-strength-bar" id="pwdStrengthBar"></div></div>
            <ul class="bel-rule-list" id="pwdRules">
                <li data-rule="len"><i class="bi bi-circle me-1"></i>10+ characters</li>
                <li data-rule="upper"><i class="bi bi-circle me-1"></i>Uppercase letter</li>
                <li data-rule="num"><i class="bi bi-circle me-1"></i>Number (0-9)</li>
                <li data-rule="sym"><i class="bi bi-circle me-1"></i>Special symbol</li>
            </ul>
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="bel-form-label">Confirm New Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control bel-input" required>
        </div>

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-shield-check me-1"></i> Update Password &amp; Continue
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="btn btn-bel-ghost btn-sm text-secondary">Sign out instead</button>
    </form>
@endsection
