@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <x-bel-page-header
        title="My Profile & Account Security"
        subtitle="Review your organisational assignment, update contact details, or change your password."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'My Profile']]"
    />

    <div class="row g-3">
        <div class="col-lg-5">
            <x-bel-card title="Organisational Profile" icon="bi-person-badge">
                <dl class="row small mb-0">
                    <dt class="col-5 bel-text-muted">Employee ID</dt>
                    <dd class="col-7 bel-mono fw-semibold">{{ $user->employee_id }}</dd>

                    <dt class="col-5 bel-text-muted">Role</dt>
                    <dd class="col-7"><span class="bel-badge bel-badge-info">{{ $user->role?->name }}</span></dd>

                    <dt class="col-5 bel-text-muted">SBU</dt>
                    <dd class="col-7">{{ $user->sbu?->name ?? 'All SBUs (System-Wide)' }}</dd>

                    <dt class="col-5 bel-text-muted">Department</dt>
                    <dd class="col-7">{{ $user->department?->name ?? '—' }}</dd>

                    <dt class="col-5 bel-text-muted">Reporting Manager</dt>
                    <dd class="col-7">{{ $user->manager ? $user->manager->name . ' (' . $user->manager->employee_id . ')' : '—' }}</dd>

                    <dt class="col-5 bel-text-muted">Last Sign-In</dt>
                    <dd class="col-7 bel-mono">{{ $user->last_login_at?->format('d M Y, H:i') ?? 'First session' }}</dd>

                    <dt class="col-5 bel-text-muted mb-0">Account Status</dt>
                    <dd class="col-7 mb-0"><x-bel-status-badge :status="$user->is_active ? 'active' : 'inactive'" /></dd>
                </dl>
            </x-bel-card>
        </div>

        <div class="col-lg-7 d-flex flex-column gap-3">
            <x-bel-card title="Update Profile Details" icon="bi-pencil-square">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="bel-form-label">Full Name</label>
                            <input type="text" name="name" class="form-control bel-input" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="bel-form-label">Internal Email</label>
                            <input type="email" name="email" class="form-control bel-input" value="{{ old('email', $user->email) }}">
                        </div>
                        <div class="col-md-7">
                            <label class="bel-form-label">Designation</label>
                            <input type="text" name="designation" class="form-control bel-input" value="{{ old('designation', $user->designation) }}">
                        </div>
                        <div class="col-md-5">
                            <label class="bel-form-label">Phone Extension</label>
                            <input type="text" name="phone_ext" class="form-control bel-input" value="{{ old('phone_ext', $user->phone_ext) }}">
                        </div>
                    </div>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn btn-bel-primary">Save Changes</button>
                    </div>
                </form>
            </x-bel-card>

            <x-bel-card title="Change Password" icon="bi-key">
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="bel-form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control bel-input" autocomplete="current-password" required>
                        </div>
                        <div class="col-md-6">
                            <label class="bel-form-label">New Password</label>
                            <input type="password" name="password" class="form-control bel-input" autocomplete="new-password" required>
                            <div class="small bel-text-muted mt-1">Min {{ $minPasswordLength }} chars, upper, lower, number &amp; symbol.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="bel-form-label">Confirm New Password</label>
                            <input type="password" name="password_confirmation" class="form-control bel-input" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn btn-bel-navy">Update Password</button>
                    </div>
                </form>
            </x-bel-card>
        </div>
    </div>
@endsection
