@extends('layouts.app')

@section('title', $roleLabel . ' Dashboard')

@section('content')
    <x-bel-page-header
        :title="$roleLabel . ' Dashboard'"
        subtitle="Real-time, role-scoped operational overview across your permitted BEL SBU workspace."
        :breadcrumbs="[['label' => 'Portal'], ['label' => 'Dashboard']]"
    >
        <x-slot:actions>
            <a href="{{ route('tasks.index', ['filter' => 'overdue']) }}" class="btn btn-bel-outline">
                <i class="bi bi-exclamation-triangle me-1 text-danger"></i> Overdue ({{ $overdueCount }})
            </a>
            <a href="{{ route('mail.index') }}" class="btn btn-bel-primary">
                <i class="bi bi-envelope me-1"></i> Mail ({{ $unreadMail }})
            </a>
        </x-slot:actions>
    </x-bel-page-header>

    <div class="row g-3 mb-4 bel-stagger">
        <div class="col-6 col-xl-3">
            <x-bel-kpi-card label="Visible Projects" :value="$projectCount" icon="bi-kanban" tone="navy" :meta="$extra['sbu_count'] ? $extra['sbu_count'] . ' Active SBUs' : 'Role-scoped access'" />
        </div>
        <div class="col-6 col-xl-3">
            <x-bel-kpi-card label="Visible Tasks" :value="$taskCount" icon="bi-list-check" tone="primary" :meta="$role === 'employee' ? 'My assigned tasks only' : 'Scoped task workload'" />
        </div>
        <div class="col-6 col-xl-3">
            @if ($extra['logged_hours'] !== null)
                <x-bel-kpi-card label="My Logged Time" :value="$extra['logged_hours']" :decimals="1" suffix=" hrs" icon="bi-stopwatch" tone="success" meta="Server-recorded task_time_logs" />
            @else
                <x-bel-kpi-card label="Avg Progress" :value="$avgProgress" suffix="%" icon="bi-graph-up-arrow" tone="success" meta="Auto-rolled up from tasks" />
            @endif
        </div>
        <div class="col-6 col-xl-3">
            @if ($extra['locked_users'] !== null)
                <x-bel-kpi-card label="Locked Accounts" :value="$extra['locked_users']" icon="bi-lock" tone="danger" :meta="$overdueCount . ' overdue task(s)'" />
            @else
                <x-bel-kpi-card label="Overdue Tasks" :value="$overdueCount" icon="bi-exclamation-triangle" tone="danger" meta="Requires follow-up" />
            @endif
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <x-bel-card title="Project Status Distribution" icon="bi-pie-chart" class="h-100">
                <div style="height: 240px; position: relative;">
                    <canvas id="dashStatusChart"></canvas>
                </div>
            </x-bel-card>
        </div>
        <div class="col-lg-7">
            <x-bel-card title="Visible Project Progress (%)" icon="bi-bar-chart" class="h-100">
                <div style="height: 240px; position: relative;">
                    <canvas id="dashBarChart"></canvas>
                </div>
            </x-bel-card>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <x-bel-card title="Urgent & Upcoming Tasks" icon="bi-clock-history" :flush="true" class="h-100">
                <div class="list-group list-group-flush">
                    @forelse ($urgentTasks as $t)
                        <a href="{{ route('tasks.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small p-3">
                            <span><strong>{{ $t->title }}</strong><br><span class="bel-text-muted">{{ $t->project?->code }} &bull; Due {{ $t->due_date?->format('Y-m-d') }} &bull; {{ $t->progress_percent }}%</span></span>
                            <x-bel-priority-badge :priority="$t->priority" />
                        </a>
                    @empty
                        <div class="p-4 text-center small text-muted">No pending tasks in scope.</div>
                    @endforelse
                </div>
            </x-bel-card>
        </div>
        <div class="col-lg-7">
            <x-bel-card title="Recent Activity" icon="bi-activity" :flush="true" class="h-100">
                <x-bel-data-table :headers="['Time', 'Actor', 'Event']">
                    @forelse ($activities as $a)
                        <tr>
                            <td class="small bel-tabular text-muted text-nowrap">{{ $a->created_at?->diffForHumans() }}</td>
                            <td class="bel-mono small fw-semibold">{{ $a->actor?->employee_id ?? 'system' }}</td>
                            <td class="small">{{ $a->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center small text-muted py-3">No activity recorded yet.</td></tr>
                    @endforelse
                </x-bel-data-table>
            </x-bel-card>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const statusData = @json($statusBreakdown);
        const barRows = @json($projectBars->map(fn ($p) => ['code' => $p->code, 'pct' => $p->progress_percent])->values());

        const sCtx = document.getElementById('dashStatusChart');
        if (sCtx && Object.keys(statusData).length) {
            new Chart(sCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(statusData).map(s => s.replace('_', ' ')),
                    datasets: [{ data: Object.values(statusData), backgroundColor: ['#0A2540', '#1565C0', '#C89B3C', '#0E7C61', '#B83227'], borderWidth: 2, borderColor: '#fff' }]
                },
                options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
            });
        }

        const bCtx = document.getElementById('dashBarChart');
        if (bCtx && barRows.length) {
            new Chart(bCtx, {
                type: 'bar',
                data: {
                    labels: barRows.map(r => r.code),
                    datasets: [{ label: 'Progress %', data: barRows.map(r => r.pct), backgroundColor: '#1565C0', borderRadius: 6 }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } }, plugins: { legend: { display: false } } }
            });
        }
    });
</script>
@endpush
