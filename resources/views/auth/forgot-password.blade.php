@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('brand-panel')
    <div>
        @include('layouts.partials.auth-brand-logo', ['subtitle' => 'Password Recovery'])
        <h1 class="h3 fw-bold text-white mb-2">Offline Password Recovery</h1>
        <p class="small" style="color: #C7D7E8;">
            No external email server (SMTP) is required. Every reset request is logged for your SBU/Super Administrator. In demo mode, a secure time-limited reset token link is also generated locally.
        </p>
    </div>
    <div class="small" style="color: #9BB7D4;">All password reset requests are recorded in immutable audit logs.</div>
@endsection

@section('content')
    <div class="mb-3">
        <a href="{{ route('login') }}" class="small text-decoration-none bel-text-muted d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Back to Sign In
        </a>
        <h2 class="h4 fw-bold mb-1">Forgot your password?</h2>
        <p class="small bel-text-muted mb-0">Enter your Employee ID to request a password reset.</p>
    </div>

    @if (session('success'))
        <x-bel-alert type="success">{{ session('success') }}</x-bel-alert>
    @endif

    @if (session('demo_reset_url'))
        <div class="bel-alert bel-alert-info">
            <div class="fw-semibold mb-1"><i class="bi bi-key me-1"></i> Offline Demo Reset Link (valid 30 min):</div>
            <a href="{{ session('demo_reset_url') }}" class="btn btn-bel-primary btn-sm mt-1">
                Open Reset Password Page <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    @if ($errors->any())
        <x-bel-alert type="danger">{{ $errors->first() }}</x-bel-alert>
    @endif

    <form method="POST" action="{{ route('password.request.store') }}">
        @csrf
        <div class="mb-3">
            <label for="employee_id" class="bel-form-label">Employee ID</label>
            <input id="employee_id" name="employee_id" type="text" value="{{ old('employee_id') }}"
                   class="form-control bel-input" placeholder="e.g., BEL-RDR-101" required autofocus>
        </div>

        <div class="mb-3">
            <label for="reason" class="bel-form-label">Remarks <span class="bel-text-muted">(optional)</span></label>
            <textarea id="reason" name="reason" rows="2" class="form-control bel-input"
                      placeholder="Brief note (e.g., forgot password or locked out)...">{{ old('reason') }}</textarea>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-send me-1"></i> Request Password Reset
            </button>
        </div>
    </form>
@endsection
