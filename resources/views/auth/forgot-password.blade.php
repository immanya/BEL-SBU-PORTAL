@extends('layouts.auth')

@section('title', 'Password Reset Request')

@section('brand-panel')
    <div class="bel-auth-brand-content">
        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-5">
            <img src="{{ asset('images/bel-emblem.svg') }}" alt="BEL Portal Emblem" width="44" height="44">
            <div class="lh-sm">
                <div class="fw-bold fs-5">BEL SBU Portal</div>
                <div class="small text-white-50 text-uppercase">Offline Password Recovery</div>
            </div>
        </a>
        <h1 class="display-6 fw-bold text-white mb-3">Admin-Assisted Reset Queue</h1>
        <p class="text-white-50" style="max-width: 440px;">
            Because this portal operates completely offline with zero external email/SMTP servers, password reset requests are securely logged for verification by your SBU or Super Administrator.
        </p>
    </div>
    <div class="bel-auth-brand-content small text-white-50">
        All reset requests are recorded in the system audit trail.
    </div>
@endsection

@section('content')
    <div class="mb-4">
        <a href="{{ route('login') }}" class="small text-decoration-none text-secondary d-inline-flex align-items-center gap-1 mb-3">
            <i class="bi bi-arrow-left"></i> Back to Sign In
        </a>
        <h2 class="h4 fw-bold mb-1">Request Password Reset</h2>
        <p class="small bel-text-muted mb-0">Submit your Employee ID. An administrator will verify your identity and issue a temporary password.</p>
    </div>

    @if ($errors->any())
        <x-bel-alert type="danger">{{ $errors->first() }}</x-bel-alert>
    @endif

    <form method="POST" action="{{ route('password.request.store') }}">
        @csrf
        <div class="mb-3">
            <label for="employee_id" class="bel-form-label">BEL Employee ID</label>
            <input id="employee_id" name="employee_id" type="text" value="{{ old('employee_id') }}"
                   class="form-control bel-input" placeholder="e.g., BEL-RDR-101" required autofocus>
        </div>

        <div class="mb-3">
            <label for="reason" class="bel-form-label">Remarks (Optional)</label>
            <textarea id="reason" name="reason" rows="3" class="form-control bel-input"
                      placeholder="Brief context (e.g., forgot temporary password, locked out)...">{{ old('reason') }}</textarea>
        </div>

        <div class="d-grid mt-4">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-send-check me-1"></i> Submit Reset Request
            </button>
        </div>
    </form>
@endsection
