<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskProgressRequest;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\TaskUpdate;
use App\Models\User;
use App\Services\AuthSecurityService;
use App\Services\FileVaultService;
use App\Services\SbuIsolationService;
use App\Services\TaskTimerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class TaskController extends Controller
{
    public function __construct(
        private readonly SbuIsolationService $isolation,
        private readonly AuthSecurityService $security,
        private readonly FileVaultService $vault,
        private readonly TaskTimerService $timers
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Task::with(['project:id,code,name,sbu_id', 'assignee:id,employee_id,name', 'milestone:id,title'])
            ->withCount(['subtasks', 'attachments']);

        $this->isolation->scopeTasks($query, $user);

        $filter = $request->string('filter')->toString();
        if ($filter === 'mine') {
            $query->where('assigned_to', $user->id);
        } elseif ($filter === 'overdue') {
            $query->where('status', '!=', 'completed')->whereDate('due_date', '<', now()->toDateString());
        } elseif ($filter === 'completed') {
            $query->where('status', 'completed');
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->trim()->toString();
            $query->where('title', 'like', "%{$q}%");
        }

        $projectsQuery = Project::query()->orderBy('code');
        $this->isolation->scopeProjects($projectsQuery, $user);

        return view('tasks.index', [
            'tasks' => $query->orderBy('due_date')->paginate(15)->withQueryString(),
            'projects' => $projectsQuery->get(['id', 'code', 'name', 'sbu_id']),
            'canAssign' => ! $user->hasRole('employee'),
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();
        $project = Project::findOrFail($data['project_id']);
        Gate::authorize('update', $project);

        if (! empty($data['milestone_id'])) {
            $ms = Milestone::findOrFail($data['milestone_id']);
            abort_if((int) $ms->project_id !== (int) $project->id, 422, 'Milestone must belong to the selected project.');
        }

        if (! empty($data['parent_task_id'])) {
            $parent = Task::findOrFail($data['parent_task_id']);
            abort_if((int) $parent->project_id !== (int) $project->id, 422, 'Subtask parent must belong to the same project.');
        }

        if (! empty($data['assigned_to'])) {
            $assignee = User::findOrFail($data['assigned_to']);
            abort_unless($this->isolation->assertSameSbu((int) $project->sbu_id, $assignee), 422, 'Assignee must be an active employee in the same SBU.');
        }

        $task = DB::transaction(function () use ($project, $data, $actor) {
            $task = Task::create([
                'project_id' => $project->id,
                'milestone_id' => $data['milestone_id'] ?? null,
                'parent_task_id' => $data['parent_task_id'] ?? null,
                'assigned_to' => $data['assigned_to'] ?? null,
                'assigned_by' => $actor->id,
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'status' => 'pending',
                'priority' => $data['priority'],
                'progress_percent' => 0,
                'due_date' => $data['due_date'],
            ]);

            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'update_type' => 'assignment',
                'new_value' => $task->assigned_to ? (string) $task->assigned_to : 'unassigned',
                'comment' => "Task created by {$actor->name}.",
            ]);

            $this->recalculateProjectProgress($project);

            return $task;
        });

        $this->security->log($actor->id, $project->sbu_id, 'task_created', Task::class, $task->id, "Created task '{$task->title}' on {$project->code}.", [], $task->only(['project_id', 'assigned_to', 'priority', 'due_date']), $request);

        return redirect()->route('tasks.show', $task)->with('success', 'Task created.');
    }

    public function show(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        $isEmployee = $request->user()->hasRole('employee');
        $task->load([
            'project:id,code,name,sbu_id,department_id,project_manager_id',
            'milestone:id,title,due_date',
            'assignee:id,employee_id,name',
            'subtasks' => fn ($q) => $q->when($isEmployee, fn ($s) => $s->where('assigned_to', $request->user()->id))->with('assignee:id,name'),
            'updates.user:id,name,employee_id',
            'attachments.uploader:id,name',
            'timeLogs' => fn ($q) => $q->when($isEmployee, fn ($t) => $t->where('user_id', $request->user()->id))->with('user:id,name,employee_id'),
        ]);

        $activeTimer = $task->timeLogs
            ->first(fn (TaskTimeLog $l) => $l->user_id === $request->user()->id && $l->isRunning());

        $totalSeconds = $isEmployee
            ? (int) $task->timeLogs->whereNotNull('duration_seconds')->sum('duration_seconds')
            : $task->totalLoggedSeconds();

        $candidates = ! $isEmployee
            ? User::where('is_active', true)->where('sbu_id', $task->project->sbu_id)->orderBy('name')->get(['id', 'employee_id', 'name'])
            : collect();

        return view('tasks.show', [
            'task' => $task,
            'activeTimer' => $activeTimer,
            'totalSeconds' => $totalSeconds,
            'candidates' => $candidates,
        ]);
    }

    public function updateProgress(UpdateTaskProgressRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('updateProgress', $task);

        $data = $request->validated();
        $oldStatus = $task->status;
        $oldProgress = $task->progress_percent;

        DB::transaction(function () use ($task, $data, $oldStatus, $oldProgress, $request) {
            $task->update([
                'status' => $data['status'],
                'progress_percent' => (int) $data['progress_percent'],
                'completed_at' => $data['status'] === 'completed' ? ($task->completed_at ?? now()) : null,
            ]);

            TaskUpdate::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'update_type' => $oldStatus !== $data['status'] ? 'status_change' : 'progress_change',
                'old_value' => "{$oldStatus} ({$oldProgress}%)",
                'new_value' => "{$data['status']} ({$data['progress_percent']}%)",
                'comment' => $data['comment'] ?? null,
            ]);

            $this->recalculateProjectProgress($task->project);
        });

        $this->security->log($request->user()->id, $task->project->sbu_id, 'task_updated', Task::class, $task->id, "Updated task #{$task->id} progress to {$data['progress_percent']}% ({$data['status']}).", ['status' => $oldStatus, 'progress' => $oldProgress], ['status' => $data['status'], 'progress' => $data['progress_percent']], $request);

        return back()->with('success', 'Task progress updated and history logged.');
    }

    public function reassign(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('reassign', $task);

        $validated = $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $assignee = User::findOrFail($validated['assigned_to']);
        abort_unless($this->isolation->assertSameSbu((int) $task->project->sbu_id, $assignee), 422, 'Assignee must belong to the same SBU.');

        $old = $task->assigned_to;
        $task->update(['assigned_to' => $assignee->id]);

        TaskUpdate::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'update_type' => 'assignment',
            'old_value' => (string) $old,
            'new_value' => (string) $assignee->id,
            'comment' => "Reassigned to {$assignee->name}.",
        ]);

        $this->security->log($request->user()->id, $task->project->sbu_id, 'task_reassigned', Task::class, $task->id, "Reassigned task #{$task->id} to {$assignee->employee_id}.", ['assigned_to' => $old], ['assigned_to' => $assignee->id], $request);

        return back()->with('success', "Task reassigned to {$assignee->name}.");
    }

    public function changeDueDate(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('changeDueDate', $task);

        $validated = $request->validate(['due_date' => ['required', 'date']]);
        $oldDate = $task->due_date?->toDateString();
        $task->update(['due_date' => $validated['due_date']]);

        TaskUpdate::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'update_type' => 'due_date_change',
            'old_value' => $oldDate,
            'new_value' => $validated['due_date'],
        ]);

        $this->security->log($request->user()->id, $task->project->sbu_id, 'task_due_date_changed', Task::class, $task->id, "Changed due date on task #{$task->id}.", ['due_date' => $oldDate], ['due_date' => $validated['due_date']], $request);

        return back()->with('success', 'Task due date updated.');
    }

    public function uploadAttachment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task);

        $request->validate(['attachment' => ['required', 'file', 'max:' . (int) config('bel.uploads.max_size_kb', 10240)]]);

        try {
            $attachment = $this->vault->store($request->file('attachment'), $task, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['attachment' => $e->getMessage()]);
        }

        TaskUpdate::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'update_type' => 'attachment',
            'new_value' => $attachment->original_name,
            'comment' => "Uploaded file (SHA-256: " . substr($attachment->sha256_hash, 0, 12) . '...).',
        ]);

        $this->security->log($request->user()->id, $task->project->sbu_id, 'attachment_uploaded', Task::class, $task->id, "Uploaded '{$attachment->original_name}' to private vault.", [], ['sha256' => $attachment->sha256_hash], $request);

        return back()->with('success', "Uploaded '{$attachment->original_name}' securely.");
    }

    public function startTimer(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('trackTime', $task);

        $this->timers->start($task, $request->user(), $request);

        return back()->with('success', 'Server-recorded task timer started.');
    }

    public function stopTimer(Request $request, Task $task, TaskTimeLog $timeLog): RedirectResponse
    {
        Gate::authorize('trackTime', $task);
        abort_if((int) $timeLog->task_id !== (int) $task->id, 404);

        $validated = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $stopped = $this->timers->stop($timeLog, $request->user(), $validated['note'] ?? null, $request);

        return back()->with('success', "Timer stopped. Server recorded {$stopped->formatted_duration}.");
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $project = $task->project;
        $title = $task->title;
        $task->delete();
        $this->recalculateProjectProgress($project);

        $this->security->log($request->user()->id, $project->sbu_id, 'task_deleted', Task::class, $task->id, "Soft-deleted task '{$title}'.", [], [], $request);

        return redirect()->route('tasks.index')->with('success', "Task '{$title}' archived.");
    }

    private function recalculateProjectProgress(Project $project): void
    {
        $avg = (int) round((float) $project->tasks()->avg('progress_percent'));
        $project->forceFill(['progress_percent' => max(0, min(100, $avg))])->saveQuietly();
    }
}
