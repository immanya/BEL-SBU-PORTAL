@extends('layouts.app')

@section('title', 'Security & System Settings')

@section('content')
    <x-bel-page-header
        title="Security & System Settings"
        subtitle="Super Admin controls for lockout thresholds, 30-min session timeout, polling cadence, task timer cap, file limits, locked accounts, and offline password reset queue."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Security Settings']]"
    />

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <x-bel-card title="Security & Runtime Policy" icon="bi-sliders">
                <form method="POST" action="{{ route('settings.page.update') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-6"><label class="bel-form-label">Max Failed Logins</label><input type="number" name="max_failed_login_attempts" min="3" max="10" value="{{ $settings['max_failed_login_attempts'] }}" class="form-control bel-input" required></div>
                        <div class="col-6"><label class="bel-form-label">Lockout (Minutes)</label><input type="number" name="lockout_minutes" min="5" max="1440" value="{{ $settings['lockout_minutes'] }}" class="form-control bel-input" required></div>
                        <div class="col-6"><label class="bel-form-label">Session Timeout (Min)</label><input type="number" name="session_timeout_minutes" min="10" max="120" value="{{ $settings['session_timeout_minutes'] }}" class="form-control bel-input" required></div>
                        <div class="col-6"><label class="bel-form-label">Password Min Length</label><input type="number" name="password_min_length" min="8" max="32" value="{{ $settings['password_min_length'] }}" class="form-control bel-input" required></div>
                        <div class="col-6"><label class="bel-form-label">Max Upload (KB)</label><input type="number" name="max_upload_kb" min="512" max="51200" value="{{ $settings['max_upload_kb'] }}" class="form-control bel-input" required></div>
                        <div class="col-6"><label class="bel-form-label">Polling Interval (Sec)</label><input type="number" name="polling_interval_seconds" min="15" max="300" value="{{ $settings['polling_interval_seconds'] }}" class="form-control bel-input" required></div>
                        <div class="col-12"><label class="bel-form-label">Task Timer Single-Session Cap (Hours)</label><input type="number" name="max_single_timer_hours" min="1" max="24" value="{{ $settings['max_single_timer_hours'] }}" class="form-control bel-input" required></div>
                    </div>
                    <div class="text-end mt-3"><button type="submit" class="btn btn-bel-primary">Save Settings</button></div>
                </form>
            </x-bel-card>
        </div>

        <div class="col-lg-6">
            <x-bel-card title="Locked Accounts ({{ $lockedUsers->count() }})" icon="bi-unlock" :flush="true" class="h-100">
                <x-bel-data-table :headers="['Employee ID', 'SBU', 'Locked Until', 'Action']">
                    @forelse ($lockedUsers as $u)
                        <tr>
                            <td class="bel-mono fw-semibold small">{{ $u->employee_id }}</td>
                            <td class="small">{{ $u->sbu?->name ?? 'System' }}</td>
                            <td class="small bel-tabular">{{ $u->locked_until?->format('H:i') }}</td>
                            <td>
                                <form method="POST" action="{{ route('settings.unlock', $u) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-bel-outline btn-sm py-0 px-2">Unlock</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center small text-muted py-4">No locked accounts.</td></tr>
                    @endforelse
                </x-bel-data-table>
            </x-bel-card>
        </div>
    </div>

    <x-bel-card title="Offline Password Reset Queue" icon="bi-key" :flush="true">
        <x-bel-data-table :headers="['Employee ID', 'Reason', 'Requested', 'Status', 'Action']">
            @forelse ($resetRequests as $req)
                <tr>
                    <td class="bel-mono fw-semibold small">{{ $req->employee_id }}</td>
                    <td class="small">{{ $req->reason ?? '—' }}</td>
                    <td class="small bel-tabular">{{ $req->created_at?->diffForHumans() }}</td>
                    <td><x-bel-status-badge :status="$req->status" /></td>
                    <td class="text-nowrap">
                        @if ($req->status === 'pending')
                            <form method="POST" action="{{ route('settings.reset-requests.handle', $req) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button name="decision" value="approved" class="btn btn-bel-outline btn-sm py-0 px-2">Approve</button>
                                <button name="decision" value="rejected" class="btn btn-sm py-0 px-2 text-danger border-0 bg-transparent">Reject</button>
                            </form>
                        @else
                            <span class="text-muted small">Handled</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center small text-muted py-4">No reset requests queued.</td></tr>
            @endforelse
        </x-bel-data-table>
    </x-bel-card>
@endsection
