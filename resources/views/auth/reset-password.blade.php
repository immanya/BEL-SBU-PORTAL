@extends('layouts.auth')

@section('title', 'Reset Password')

@section('brand-panel')
    <div>
        @include('layouts.partials.auth-brand-logo', ['subtitle' => 'Set New Password'])
        <h1 class="h3 fw-bold text-white mb-2">Verified Token Reset</h1>
        <p class="small" style="color: #C7D7E8;">
            Reset tokens are stored as SHA-256 hashes and expire automatically after 30 minutes. Completing the reset unlocks your account and deletes the token immediately.
        </p>
    </div>
    <div class="small" style="color: #9BB7D4;">Minimum {{ $minPasswordLength }} characters with upper, lower, number &amp; symbol.</div>
@endsection

@section('content')
    <div class="mb-3">
        <a href="{{ route('login') }}" class="small text-decoration-none bel-text-muted d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Back to Sign In
        </a>
        <h2 class="h4 fw-bold mb-1">Reset Password</h2>
        <p class="small bel-text-muted mb-0">Confirm your Employee ID and choose a new strong password.</p>
    </div>

    @if ($errors->any())
        <x-bel-alert type="danger">{{ $errors->first() }}</x-bel-alert>
    @endif

    <form method="POST" action="{{ route('password.reset.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="employee_id" class="bel-form-label">Employee ID</label>
            <input id="employee_id" name="employee_id" type="text" value="{{ old('employee_id', $employeeId) }}"
                   class="form-control bel-input" required>
        </div>

        <div class="mb-3">
            <label for="reset_password" class="bel-form-label">New Password</label>
            <div class="input-group">
                <input id="reset_password" name="password" type="password" class="form-control bel-input"
                       data-bel-strength-target autocomplete="new-password" required autofocus>
                <button type="button" class="btn btn-bel-outline" data-bel-toggle-password="reset_password"><i class="bi bi-eye"></i></button>
            </div>
            <div class="progress mt-2" style="height: 4px;">
                <div id="pwdStrengthBar" class="progress-bar" role="progressbar" style="width: 0%;"></div>
            </div>
            <ul id="pwdRules" class="list-unstyled d-flex flex-wrap gap-2 mt-1 mb-0 small bel-text-muted" style="font-size: 11.5px;">
                <li data-rule="len"><i class="bi bi-circle me-1"></i>{{ $minPasswordLength }}+ chars</li>
                <li data-rule="upper"><i class="bi bi-circle me-1"></i>Upper &amp; lower</li>
                <li data-rule="num"><i class="bi bi-circle me-1"></i>Number</li>
                <li data-rule="sym"><i class="bi bi-circle me-1"></i>Symbol</li>
            </ul>
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="bel-form-label">Confirm New Password</label>
            <div class="input-group">
                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control bel-input" autocomplete="new-password" required>
                <button type="button" class="btn btn-bel-outline" data-bel-toggle-password="password_confirmation"><i class="bi bi-eye"></i></button>
            </div>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-check2-circle me-1"></i> Save New Password
            </button>
        </div>
    </form>
@endsection
