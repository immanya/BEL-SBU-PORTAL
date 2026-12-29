@extends('layouts.app')

@section('title', 'Reports & Analytics')

@section('content')
    <x-bel-page-header
        title="Reports & Analytics"
        subtitle="Scoped project, task, overdue, workload, and server-recorded time-log analytics with formula-safe CSV export."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Reports']]"
    >
        <x-slot:actions>
            <a href="{{ route('reports.export', 'projects') }}" class="btn btn-bel-primary btn-sm">Projects CSV</a>
            <a href="{{ route('reports.export', 'tasks') }}" class="btn btn-bel-outline btn-sm">Tasks CSV</a>
            <a href="{{ route('reports.export', 'overdue') }}" class="btn btn-bel-outline btn-sm">Overdue CSV</a>
            <a href="{{ route('reports.export', 'time_logs') }}" class="btn btn-bel-outline btn-sm">Time Logs CSV</a>
            @if (!$isEmployee)
                <a href="{{ route('reports.export', 'workload') }}" class="btn btn-bel-outline btn-sm">Workload CSV</a>
            @endif
        </x-slot:actions>
    </x-bel-page-header>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><x-bel-kpi-card label="Overdue Tasks" :value="$overdueTasks->count()" icon="bi-exclamation-triangle" tone="danger" meta="Active past due date" /></div>
        <div class="col-md-4"><x-bel-kpi-card label="Server Time Logged" :value="$loggedHours" :decimals="2" suffix=" hrs" icon="bi-stopwatch" tone="success" meta="From task_time_logs" /></div>
        <div class="col-md-4"><x-bel-kpi-card label="SBUs Covered" :value="$sbuBreakdown->count()" icon="bi-diagram-3" tone="navy" meta="Strictly role-scoped" /></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-4"><x-bel-card title="Projects by SBU" icon="bi-bar-chart" class="h-100"><div style="height:240px;position:relative;"><canvas id="repSbuChart"></canvas></div></x-bel-card></div>
        <div class="col-lg-4"><x-bel-card title="Task Status Mix" icon="bi-pie-chart" class="h-100"><div style="height:240px;position:relative;"><canvas id="repTaskChart"></canvas></div></x-bel-card></div>
        <div class="col-lg-4"><x-bel-card title="Employee Workload" icon="bi-people" class="h-100">
            @if (!$isEmployee && $workload->isNotEmpty())
                <div style="height:240px;position:relative;"><canvas id="repWorkChart"></canvas></div>
            @else
                <x-bel-empty-state icon="bi-shield-lock" title="Personal Scope" description="Colleagues' workload charts are hidden for Employees." />
            @endif
        </x-bel-card></div>
    </div>

    <x-bel-card title="Overdue Tasks Summary" icon="bi-clock-history" :flush="true">
        <x-bel-data-table :headers="['Task', 'Project', 'Assignee', 'Due Date', 'Progress']">
            @forelse ($overdueTasks as $t)
                <tr>
                    <td><a href="{{ route('tasks.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->title }}</a></td>
                    <td class="small bel-mono">{{ $t->project?->code }}</td>
                    <td class="small">{{ $t->assignee?->name ?? 'Unassigned' }}</td>
                    <td class="small text-danger fw-bold bel-tabular">{{ $t->due_date?->format('Y-m-d') }}</td>
                    <td class="fw-bold bel-tabular">{{ $t->progress_percent }}%</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center small text-muted py-3">No overdue tasks in scope.</td></tr>
            @endforelse
        </x-bel-data-table>
    </x-bel-card>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const sbus = @json($sbuBreakdown->map(fn ($s) => ['name' => $s->name, 'count' => $s->projects_count])->values());
        const statusMix = @json($taskStatusMix);
        const workload = @json($workload->map(fn ($u) => ['name' => $u->name, 'count' => $u->tasks_count])->values());

        new Chart(document.getElementById('repSbuChart'), {
            type: 'bar',
            data: { labels: sbus.map(s => s.name), datasets: [{ data: sbus.map(s => s.count), backgroundColor: '#0A2540', borderRadius: 5 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
        if (Object.keys(statusMix).length) {
            new Chart(document.getElementById('repTaskChart'), {
                type: 'doughnut',
                data: { labels: Object.keys(statusMix), datasets: [{ data: Object.values(statusMix), backgroundColor: ['#1565C0', '#0E7C61', '#C89B3C', '#B83227', '#486581'] }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        }
        const wc = document.getElementById('repWorkChart');
        if (wc && workload.length) {
            new Chart(wc, {
                type: 'bar',
                data: { labels: workload.map(w => w.name), datasets: [{ data: workload.map(w => w.count), backgroundColor: '#1565C0', borderRadius: 5 }] },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        }
    });
</script>
@endpush
