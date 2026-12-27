@extends('layouts.auth')

@section('title', 'Request Account (Sign Up)')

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
            Intranet Account Registration
        </h1>
        <p class="text-white-50 mb-4" style="max-width: 440px;">
            Submit your Employee ID and SBU details to request portal access. For defence intranet security, every new account stays pending until verified by your SBU Admin or Super Admin.
        </p>

        <div class="d-flex flex-column gap-3" style="max-width: 460px;">
            <div class="bel-auth-feature">
                <i class="bi bi-person-check text-success fs-5"></i>
                <div class="small">
                    <div class="fw-semibold text-white">Admin-Verified Onboarding</div>
                    <div class="text-white-50">New accounts remain inactive until activated inside Organisation Management.</div>
                </div>
            </div>
            <div class="bel-auth-feature">
                <i class="bi bi-shield-lock text-warning fs-5"></i>
                <div class="small">
                    <div class="fw-semibold text-white">Least-Privilege Default Role</div>
                    <div class="text-white-50">Self-registered users always start with the Employee role; role upgrades are admin-only.</div>
                </div>
            </div>
            <div class="bel-auth-feature">
                <i class="bi bi-key text-info fs-5"></i>
                <div class="small">
                    <div class="fw-semibold text-white">Strong Password Policy</div>
                    <div class="text-white-50">Minimum {{ $minPasswordLength }} characters with upper, lower, number, and symbol.</div>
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
    <div class="mb-3">
        <a href="{{ route('login') }}" class="small text-decoration-none text-secondary d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi bi-arrow-left"></i> Back to Sign In
        </a>
        <h2 class="h4 fw-bold mb-1">Request an account</h2>
        <p class="small bel-text-muted mb-0">Fill in your details below. Approval is required before first sign-in.</p>
    </div>

    @if ($errors->any())
        <x-bel-alert type="danger">
            {{ $errors->first() }}
        </x-bel-alert>
    @endif

    <form method="POST" action="{{ route('register.submit') }}" novalidate>
        @csrf

        <div class="row g-2 mb-2">
            <div class="col-sm-5">
                <label for="employee_id" class="bel-form-label">Employee ID <span class="text-danger">*</span></label>
                <input id="employee_id"
                       name="employee_id"
                       type="text"
                       value="{{ old('employee_id') }}"
                       class="form-control bel-input @error('employee_id') is-invalid @enderror"
                       placeholder="BEL-RDR-105"
                       autocomplete="username"
                       required
                       autofocus>
            </div>
            <div class="col-sm-7">
                <label for="name" class="bel-form-label">Full Name <span class="text-danger">*</span></label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name') }}"
                       class="form-control bel-input @error('name') is-invalid @enderror"
                       placeholder="Your full name"
                       required>
            </div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-sm-6">
                <label for="email" class="bel-form-label">Internal Email <span class="text-muted">(optional)</span></label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       class="form-control bel-input @error('email') is-invalid @enderror"
                       placeholder="name@bel.local">
            </div>
            <div class="col-sm-6">
                <label for="designation" class="bel-form-label">Designation <span class="text-muted">(optional)</span></label>
                <input id="designation"
                       name="designation"
                       type="text"
                       value="{{ old('designation') }}"
                       class="form-control bel-input @error('designation') is-invalid @enderror"
                       placeholder="e.g., Engineer">
            </div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-sm-6">
                <label for="sbu_id" class="bel-form-label">Strategic Business Unit <span class="text-danger">*</span></label>
                <select id="sbu_id" name="sbu_id" class="form-select bel-input @error('sbu_id') is-invalid @enderror" required>
                    <option value="">Select SBU...</option>
                    @foreach ($sbus as $sbu)
                        <option value="{{ $sbu->id }}" @selected(old('sbu_id') == $sbu->id)>{{ $sbu->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6">
                <label for="department_id" class="bel-form-label">Department <span class="text-muted">(optional)</span></label>
                <select id="department_id" name="department_id" class="form-select bel-input @error('department_id') is-invalid @enderror">
                    <option value="">Select department...</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" data-sbu="{{ $dept->sbu_id }}" @selected(old('department_id') == $dept->id)>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mb-2">
            <label for="reg_password" class="bel-form-label">Password <span class="text-danger">*</span></label>
            <div class="input-group">
                <input id="reg_password"
                       name="password"
                       type="password"
                       class="form-control bel-input @error('password') is-invalid @enderror"
                       placeholder="Min {{ $minPasswordLength }} chars, Aa1@"
                       autocomplete="new-password"
                       data-bel-strength-target
                       required>
                <button type="button"
                        class="btn btn-bel-outline"
                        data-bel-toggle-password="reg_password"
                        aria-label="Show or hide password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            <div class="progress mt-2" style="height: 4px;">
                <div id="pwdStrengthBar" class="progress-bar" role="progressbar" style="width: 0%;"></div>
            </div>
            <ul id="pwdRules" class="list-unstyled d-flex flex-wrap gap-2 mt-1 mb-0 small text-secondary" style="font-size: 0.72rem;">
                <li data-rule="len"><i class="bi bi-circle me-1"></i>{{ $minPasswordLength }}+ chars</li>
                <li data-rule="upper"><i class="bi bi-circle me-1"></i>Upper &amp; lower</li>
                <li data-rule="num"><i class="bi bi-circle me-1"></i>Number</li>
                <li data-rule="sym"><i class="bi bi-circle me-1"></i>Symbol</li>
            </ul>
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="bel-form-label">Confirm Password <span class="text-danger">*</span></label>
            <div class="input-group">
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       class="form-control bel-input"
                       placeholder="Re-enter password"
                       autocomplete="new-password"
                       required>
                <button type="button"
                        class="btn btn-bel-outline"
                        data-bel-toggle-password="password_confirmation"
                        aria-label="Show or hide confirm password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="d-grid mt-3">
            <button type="submit" class="btn btn-bel-primary py-2">
                <i class="bi bi-person-plus me-1"></i> Submit Registration Request
            </button>
        </div>
    </form>

    <div class="text-center mt-3 small text-secondary">
        Already have an account?
        <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Sign in</a>
    </div>

    <script>
        (function () {
            const sbuSelect = document.getElementById('sbu_id');
            const deptSelect = document.getElementById('department_id');
            if (!sbuSelect || !deptSelect) return;

            function filterDepartments() {
                const selectedSbu = sbuSelect.value;
                Array.from(deptSelect.options).forEach((opt) => {
                    if (!opt.value) return;
                    const match = !selectedSbu || opt.dataset.sbu === selectedSbu;
                    opt.hidden = !match;
                    opt.disabled = !match;
                });
                const current = deptSelect.options[deptSelect.selectedIndex];
                if (current && current.disabled) deptSelect.value = '';
            }

            sbuSelect.addEventListener('change', filterDepartments);
            filterDepartments();
        })();
    </script>
@endsection
