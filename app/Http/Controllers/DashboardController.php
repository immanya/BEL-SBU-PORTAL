<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MessageRecipient;
use App\Models\Project;
use App\Models\Sbu;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Services\SbuIsolationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly SbuIsolationService $isolation) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user->role?->slug ?? 'employee';

        $projectsQuery = Project::query();
        $this->isolation->scopeProjects($projectsQuery, $user);

        $tasksQuery = Task::query();
        $this->isolation->scopeTasks($tasksQuery, $user);

        $projectCount = (clone $projectsQuery)->count();
        $taskCount = (clone $tasksQuery)->count();
        $overdueCount = (clone $tasksQuery)
            ->where('status', '!=', 'completed')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();
        $avgProgress = $role === 'employee'
            ? (int) round((float) (clone $tasksQuery)->avg('progress_percent'))
            : (int) round((float) (clone $projectsQuery)->avg('progress_percent'));

        $statusBreakdown = $role === 'employee'
            ? (clone $tasksQuery)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all()
            : (clone $projectsQuery)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

        $projectBars = $role === 'employee'
            ? (clone $tasksQuery)
                ->orderByDesc('progress_percent')
                ->limit(8)
                ->get(['title as code', 'progress_percent'])
            : (clone $projectsQuery)
                ->orderByDesc('progress_percent')
                ->limit(8)
                ->get(['code', 'progress_percent']);

        $urgentTasks = (clone $tasksQuery)
            ->with('project:id,code')
            ->where('status', '!=', 'completed')
            ->orderBy('due_date')
            ->limit(5)
            ->get(['id', 'project_id', 'title', 'due_date', 'priority', 'status', 'progress_percent']);

        $unreadMail = MessageRecipient::where('recipient_id', $user->id)
            ->where('folder', 'inbox')
            ->where('is_read', false)
            ->count();

        // Role-specific extra metrics
        $extra = [
            'sbu_count' => $role === 'super_admin' ? Sbu::where('is_active', true)->count() : null,
            'locked_users' => $role === 'super_admin' ? User::whereNotNull('locked_until')->where('locked_until', '>', now())->count() : null,
            'logged_hours' => in_array($role, ['employee', 'project_manager'], true)
                ? round(((int) TaskTimeLog::where('user_id', $user->id)->whereNotNull('duration_seconds')->sum('duration_seconds')) / 3600, 1)
                : null,
        ];

        // Audit activity strictly scoped (Employees see only own events)
        $activityQuery = AuditLog::with('actor:id,employee_id,name')->latest('created_at')->limit(6);
        if ($role === 'super_admin') {
            // System-wide visibility
        } elseif ($role === 'sbu_admin') {
            $activityQuery->where('sbu_id', $user->sbu_id);
        } else {
            $activityQuery->where('actor_id', $user->id);
        }

        return view('dashboards.index', [
            'role' => $role,
            'roleLabel' => $user->role?->name ?? 'Employee',
            'projectCount' => $projectCount,
            'taskCount' => $taskCount,
            'overdueCount' => $overdueCount,
            'avgProgress' => $avgProgress,
            'unreadMail' => $unreadMail,
            'statusBreakdown' => $statusBreakdown,
            'projectBars' => $projectBars,
            'urgentTasks' => $urgentTasks,
            'activities' => $activityQuery->get(),
            'extra' => $extra,
        ]);
    }
}
