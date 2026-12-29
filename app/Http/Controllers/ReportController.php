<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Sbu;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Services\AuthSecurityService;
use App\Services\CsvImportExportService;
use App\Services\SbuIsolationService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly SbuIsolationService $isolation,
        private readonly CsvImportExportService $csv,
        private readonly AuthSecurityService $security
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user->hasRole('employee'), 403, 'Reports are restricted to management and administrators.');
        $isSuper = $user->hasRole('super_admin');
        $isEmployee = false;

        $projectsQuery = Project::query();
        $this->isolation->scopeProjects($projectsQuery, $user);

        $tasksQuery = Task::query();
        $this->isolation->scopeTasks($tasksQuery, $user);

        $sbuBreakdown = Sbu::query()
            ->when(! $isSuper, fn ($q) => $q->where('id', $user->sbu_id))
            ->withCount(['projects' => fn ($q) => $this->isolation->scopeProjects($q, $user)])
            ->orderBy('id')
            ->get(['id', 'name']);

        $taskStatusMix = (clone $tasksQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $workload = $isEmployee
            ? collect()
            : User::query()
                ->when(! $isSuper, fn ($q) => $q->where('sbu_id', $user->sbu_id))
                ->when($user->hasRole('hod'), fn ($q) => $q->where('department_id', $user->department_id))
                ->withCount(['tasks' => fn ($q) => $this->isolation->scopeTasks($q, $user)])
                ->orderByDesc('tasks_count')
                ->limit(10)
                ->get(['id', 'employee_id', 'name']);

        $overdueTasks = (clone $tasksQuery)
            ->with(['project:id,code,name', 'assignee:id,name'])
            ->where('status', '!=', 'completed')
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->limit(15)
            ->get();

        $loggedHours = round(((int) TaskTimeLog::query()
            ->whereNotNull('duration_seconds')
            ->whereIn('task_id', (clone $tasksQuery)->select('id'))
            ->sum('duration_seconds')) / 3600, 2);

        return view('reports.index', [
            'sbuBreakdown' => $sbuBreakdown,
            'taskStatusMix' => $taskStatusMix,
            'workload' => $workload,
            'overdueTasks' => $overdueTasks,
            'loggedHours' => $loggedHours,
            'isEmployee' => $isEmployee,
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        $user = $request->user();
        abort_if($user->hasRole('employee'), 403, 'Reports and exports are restricted to management and administrators.');
        abort_unless(in_array($type, ['projects', 'tasks', 'workload', 'overdue', 'time_logs'], true), 404);

        if ($type === 'workload') {
            abort_if($user->hasRole('employee'), 403, 'Employees cannot export colleagues workload reports.');
        }

        $this->security->log($user->id, $user->sbu_id, 'report_exported', null, null, "Exported CSV report: {$type}.", [], ['type' => $type], $request);

        if ($type === 'projects') {
            $query = Project::with(['sbu:id,name', 'department:id,name', 'manager:id,name']);
            $this->isolation->scopeProjects($query, $user);

            return $this->csv->streamCsv(
                'bel-projects-report.csv',
                ['Code', 'Name', 'SBU', 'Department', 'PM', 'Priority', 'Status', 'Progress%', 'Target Date'],
                $query->orderBy('code')->get()->map(fn (Project $p) => [
                    $p->code, $p->name, $p->sbu?->name, $p->department?->name, $p->manager?->name,
                    $p->priority, $p->status, $p->progress_percent, $p->target_end_date?->format('Y-m-d'),
                ])
            );
        }

        if ($type === 'tasks' || $type === 'overdue') {
            $query = Task::with(['project:id,code', 'assignee:id,employee_id,name']);
            $this->isolation->scopeTasks($query, $user);
            if ($type === 'overdue') {
                $query->where('status', '!=', 'completed')->whereDate('due_date', '<', now()->toDateString());
            }

            return $this->csv->streamCsv(
                "bel-{$type}-report.csv",
                ['Task ID', 'Title', 'Project', 'Assignee', 'Priority', 'Status', 'Progress%', 'Due Date'],
                $query->orderBy('due_date')->get()->map(fn (Task $t) => [
                    $t->id, $t->title, $t->project?->code, $t->assignee?->name,
                    $t->priority, $t->status, $t->progress_percent, $t->due_date?->format('Y-m-d'),
                ])
            );
        }

        if ($type === 'time_logs') {
            $taskIds = Task::query();
            $this->isolation->scopeTasks($taskIds, $user);

            $logs = TaskTimeLog::with(['task:id,title', 'user:id,employee_id,name'])
                ->whereNotNull('duration_seconds')
                ->whereIn('task_id', $taskIds->select('id'))
                ->when($user->hasRole('employee'), fn ($q) => $q->where('user_id', $user->id))
                ->latest('started_at')->get();

            return $this->csv->streamCsv(
                'bel-task-time-logs.csv',
                ['Log ID', 'Task', 'Employee ID', 'Employee', 'Started At', 'Stopped At', 'Duration Seconds', 'Note'],
                $logs->map(fn (TaskTimeLog $l) => [
                    $l->id, $l->task?->title, $l->user?->employee_id, $l->user?->name,
                    $l->started_at?->toDateTimeString(), $l->stopped_at?->toDateTimeString(), $l->duration_seconds, $l->note,
                ])
            );
        }

        // Workload
        $users = User::query()
            ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where('sbu_id', $user->sbu_id))
            ->when($user->hasRole('hod'), fn ($q) => $q->where('department_id', $user->department_id))
            ->with(['sbu:id,name', 'department:id,name'])
            ->withCount(['tasks' => fn ($q) => $this->isolation->scopeTasks($q, $user)])
            ->orderByDesc('tasks_count')->get();

        return $this->csv->streamCsv(
            'bel-workload-report.csv',
            ['Employee ID', 'Name', 'SBU', 'Department', 'Scoped Tasks Count'],
            $users->map(fn (User $u) => [$u->employee_id, $u->name, $u->sbu?->name, $u->department?->name, $u->tasks_count])
        );
    }
}
