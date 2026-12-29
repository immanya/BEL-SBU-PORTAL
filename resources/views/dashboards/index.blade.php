@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-bel-page-header
        :title="$roleLabel . ' Dashboard'"
        :subtitle="auth()->user()->name . ' (' . auth()->user()->employee_id . ') • ' . (auth()->user()->sbu?->name ?? 'All Strategic Business Units')"
        :breadcrumbs="[['label' => 'Dashboard']]"
    >
        <x-slot:actions>
            <a href="{{ route('tasks.index') }}" class="btn btn-bel-outline btn-sm"><i class="bi bi-check2-square me-1"></i> Tasks</a>
            <a href="{{ route('projects.index') }}" class="btn btn-bel-primary btn-sm"><i class="bi bi-folder2-open me-1"></i> Projects</a>
        </x-slot:actions>
    </x-bel-page-header>

    <!-- Minimalist Enterprise KPI Strip -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
            <div class="bel-kpi-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="bel-kpi-label">Projects</div>
                        <div class="bel-kpi-value">{{ $projectCount }}</div>
                        <div class="bel-kpi-meta">Avg progress: {{ $avgProgress }}%</div>
                    </div>
                    <span class="bel-kpi-icon"><i class="bi bi-folder2-open"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="bel-kpi-card is-navy">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="bel-kpi-label">{{ $role === 'employee' ? 'My Tasks' : 'Tasks' }}</div>
                        <div class="bel-kpi-value">{{ $taskCount }}</div>
                        <div class="bel-kpi-meta">{{ $extra['logged_hours'] !== null ? $extra['logged_hours'] . ' hrs logged (server)' : 'Scoped to your role' }}</div>
                    </div>
                    <span class="bel-kpi-icon"><i class="bi bi-check2-square"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="bel-kpi-card {{ $overdueCount > 0 ? 'is-danger' : 'is-success' }}">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="bel-kpi-label">Overdue Tasks</div>
                        <div class="bel-kpi-value">{{ $overdueCount }}</div>
                        <div class="bel-kpi-meta">{{ $overdueCount > 0 ? 'Needs attention' : 'All on schedule' }}</div>
                    </div>
                    <span class="bel-kpi-icon"><i class="bi bi-exclamation-circle"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="bel-kpi-card is-warning">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="bel-kpi-label">{{ $role === 'super_admin' ? 'Active SBUs' : 'Unread Mail' }}</div>
                        <div class="bel-kpi-value">{{ $role === 'super_admin' ? ($extra['sbu_count'] ?? 6) : $unreadMail }}</div>
                        <div class="bel-kpi-meta">
                            @if ($role === 'super_admin')
                                Locked accounts: {{ $extra['locked_users'] ?? 0 }}
                            @else
                                Internal intranet inbox
                            @endif
                        </div>
                    </div>
                    <span class="bel-kpi-icon"><i class="bi {{ $role === 'super_admin' ? 'bi-building' : 'bi-envelope' }}"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <!-- Project Progress Overview (Clean HTML bars — zero clutter) -->
        <div class="col-lg-7">
            <x-bel-card :title="$role === 'employee' ? 'My Assigned Work Progress' : 'Project Progress'" :subtitle="$role === 'employee' ? 'Only tasks assigned directly to you' : 'Latest projects within your authorised scope'" icon="bi-bar-chart-steps">
                @if ($projectBars->isEmpty())
                    <x-bel-empty-state icon="bi-folder" :title="$role === 'employee' ? 'No tasks assigned yet' : 'No projects yet'" :message="$role === 'employee' ? 'Your assigned tasks will appear here.' : 'Projects assigned to your SBU/department will appear here.'" />
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach ($projectBars as $p)
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="bel-mono fw-semibold">{{ \Illuminate\Support\Str::limit($p->code, 42) }}</span>
                                    <span class="fw-semibold">{{ $p->progress_percent }}%</span>
                                </div>
                                <div class="bel-progress">
                                    <div class="bel-progress-bar {{ $p->progress_percent >= 80 ? 'is-success' : ($p->progress_percent >= 40 ? '' : 'is-warning') }}" style="width: {{ $p->progress_percent }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-bel-card>
        </div>

        <!-- Status Summary -->
        <div class="col-lg-5">
            <x-bel-card :title="$role === 'employee' ? 'My Task Status Summary' : 'Project Status Summary'" icon="bi-pie-chart">
                @if (empty($statusBreakdown))
                    <x-bel-empty-state icon="bi-clipboard" title="No status data" message="Create a project to populate summary counts." />
                @else
                    <table class="bel-table">
                        <thead><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
                        <tbody>
                            @foreach ($statusBreakdown as $st => $cnt)
                                <tr>
                                    <td><x-bel-status-badge :status="$st" /></td>
                                    <td class="text-end fw-bold bel-mono">{{ $cnt }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-bel-card>
        </div>
    </div>

    <div class="row g-3">
        <!-- Upcoming / Urgent Tasks -->
        <div class="col-lg-7">
            <x-bel-card title="Priority & Upcoming Tasks" icon="bi-list-task" :flush="true">
                @if ($urgentTasks->isEmpty())
                    <x-bel-empty-state icon="bi-check2-circle" title="All caught up" message="No pending or overdue tasks right now." />
                @else
                    <x-bel-data-table :headers="['Project', 'Task', 'Priority', 'Due Date', 'Status']">
                        @foreach ($urgentTasks as $t)
                            <tr>
                                <td class="bel-mono small text-nowrap">{{ $t->project?->code }}</td>
                                <td><a href="{{ route('tasks.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->title }}</a></td>
                                <td><x-bel-priority-badge :priority="$t->priority" /></td>
                                <td class="bel-mono small text-nowrap {{ $t->due_date && $t->due_date->isPast() && $t->status !== 'completed' ? 'text-danger fw-semibold' : '' }}">
                                    {{ $t->due_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td><x-bel-status-badge :status="$t->status" /></td>
                            </tr>
                        @endforeach
                    </x-bel-data-table>
                @endif
            </x-bel-card>
        </div>

        <!-- Scoped Recent Activity -->
        <div class="col-lg-5">
            <x-bel-card title="Recent Activity" icon="bi-clock-history" :flush="true">
                @if ($activities->isEmpty())
                    <x-bel-empty-state icon="bi-journal" title="No recent events" message="Activity records will appear here." />
                @else
                    <x-bel-data-table :headers="['Event', 'Time']">
                        @foreach ($activities as $a)
                            <tr>
                                <td>
                                    <div class="fw-medium small">{{ $a->description }}</div>
                                    <div class="bel-mono bel-text-muted" style="font-size: 11px;">{{ $a->actor?->employee_id ?? 'SYSTEM' }} &bull; {{ $a->event_type }}</div>
                                </td>
                                <td class="bel-mono small bel-text-muted text-nowrap">{{ $a->created_at?->format('d M, H:i') }}</td>
                            </tr>
                        @endforeach
                    </x-bel-data-table>
                @endif
            </x-bel-card>
        </div>
    </div>
@endsection
