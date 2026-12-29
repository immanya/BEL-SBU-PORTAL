@extends('layouts.app')

@section('title', 'Admin Permissions & Security Measurements')

@section('content')
    <x-bel-page-header
        title="Role Permissions & Security Controls"
        subtitle="Super Admin control center: choose granular role permissions, configure lockdown/IP/expiry rules, and terminate active sessions."
        :breadcrumbs="[['label' => 'Settings', 'url' => route('settings.page')], ['label' => 'Permissions & Security']]"
    />

    {{-- Security Measurements --}}
    <x-bel-card title="Advanced Security Measurements" icon="bi-shield-lock" class="mb-4">
        <form method="POST" action="{{ route('settings.controls.update') }}">
            @csrf @method('PUT')
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="lockdownToggle" name="lockdown_mode" value="1" @checked($lockdownMode)>
                        <label class="form-check-label fw-semibold" for="lockdownToggle">Emergency Lockdown Mode</label>
                        <div class="small bel-text-muted">Blocks non-Super-Admin access (HTTP 503).</div>
                    </div>
                </div>
                <div class="col-md-5">
                    <label class="bel-form-label">Intranet IP Allowlist (comma-separated, optional)</label>
                    <input type="text" name="ip_allowlist" class="form-control bel-input bel-mono small" value="{{ $ipAllowlist }}" placeholder="e.g., 192.168.1.10, 10.0.0.25 (localhost always allowed)">
                </div>
                <div class="col-md-2">
                    <label class="bel-form-label">Password Expiry (Days)</label>
                    <input type="number" name="password_expiry_days" min="0" max="365" value="{{ $passwordExpiryDays }}" class="form-control bel-input">
                    <div class="small bel-text-muted">0 = never expire</div>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-bel-primary">Apply Security</button>
                </div>
            </div>
        </form>
    </x-bel-card>

    {{-- Dynamic Role Permission Matrix --}}
    <x-bel-card title="Choose Permissions per Role" subtitle="Super Admin permissions are locked ON to prevent accidental self-lockout." icon="bi-ui-checks" class="mb-4" :flush="true">
        <form method="POST" action="{{ route('settings.permissions.update') }}">
            @csrf @method('PUT')
            <div class="bel-table-wrap">
                <table class="bel-table">
                    <thead>
                        <tr>
                            <th>Permission</th>
                            @foreach ($roles as $role)
                                <th class="text-center">{{ $role->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($permissionGroups as $group => $perms)
                            <tr class="table-light"><td colspan="{{ $roles->count() + 1 }}" class="fw-bold small text-uppercase text-primary">{{ $group }}</td></tr>
                            @foreach ($perms as $perm)
                                <tr>
                                    <td>
                                        <div class="fw-semibold small">{{ $perm->name }}</div>
                                        <div class="bel-mono bel-text-muted" style="font-size:0.7rem;">{{ $perm->slug }}</div>
                                    </td>
                                    @foreach ($roles as $role)
                                        @php
                                            $isSuper = $role->slug === 'super_admin';
                                            $lockedOff = !$isSuper && $perm->is_super_admin_only;
                                            $checked = $isSuper || $role->permissions->contains('id', $perm->id);
                                        @endphp
                                        <td class="text-center">
                                            <input type="checkbox"
                                                   class="form-check-input"
                                                   name="matrix[{{ $role->id }}][]"
                                                   value="{{ $perm->id }}"
                                                   @checked($checked)
                                                   @disabled($isSuper || $lockedOff)>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="bel-card-footer text-end">
                <button type="submit" class="btn btn-bel-primary"><i class="bi bi-check2-circle me-1"></i> Save Permissions Live</button>
            </div>
        </form>
    </x-bel-card>

    {{-- Active Sessions Manager --}}
    <x-bel-card title="Active Sessions Manager" subtitle="Force-terminate any logged-in session immediately." icon="bi-display" :flush="true">
        <x-bel-data-table :headers="['User', 'IP Address', 'Last Activity', 'Action']">
            @forelse ($activeSessions as $sess)
                <tr>
                    <td class="small"><strong>{{ $sess->name ?? 'Guest' }}</strong> <span class="bel-mono bel-text-muted">{{ $sess->employee_id ?? '' }}</span></td>
                    <td class="bel-mono small">{{ $sess->ip_address ?? '—' }}</td>
                    <td class="small bel-tabular">{{ date('Y-m-d H:i:s', $sess->last_activity) }}</td>
                    <td>
                        @if ($sess->id !== session()->getId())
                            <form method="POST" action="{{ route('settings.sessions.revoke', $sess->id) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">Force Logout</button>
                            </form>
                        @else
                            <x-bel-status-badge status="active" label="Current" />
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center small text-muted py-3">No active sessions.</td></tr>
            @endforelse
        </x-bel-data-table>
    </x-bel-card>
@endsection
