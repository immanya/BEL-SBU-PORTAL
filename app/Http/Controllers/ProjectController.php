<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Department;
use App\Models\Project;
use App\Models\Sbu;
use App\Models\User;
use App\Services\AuthSecurityService;
use App\Services\SbuIsolationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly SbuIsolationService $isolation,
        private readonly AuthSecurityService $security
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Project::with(['sbu:id,name', 'department:id,name', 'manager:id,name,employee_id'])
            ->withCount('members');

        $this->isolation->scopeProjects($query, $user);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority')->toString());
        }
        if ($request->filled('sbu_id') && $user->hasRole('super_admin')) {
            $query->where('sbu_id', (int) $request->input('sbu_id'));
        }
        if ($request->filled('q')) {
            $q = $request->string('q')->trim()->toString();
            $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$q}%")
                ->orWhere('code', 'like', "%{$q}%"));
        }

        $projects = $query->latest()->paginate(15)->withQueryString();

        $isEmployee = $user->hasRole('employee');

        return view('projects.index', [
            'projects' => $projects,
            'isEmployee' => $isEmployee,
            'sbus' => $user->hasRole('super_admin') ? Sbu::where('is_active', true)->orderBy('id')->get() : collect(),
            'departments' => $isEmployee ? collect() : Department::where('is_active', true)
                ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where('sbu_id', $user->sbu_id))
                ->orderBy('name')->get(),
            'managers' => $isEmployee ? collect() : User::where('is_active', true)
                ->whereHas('role', fn ($q) => $q->whereIn('slug', ['project_manager', 'hod']))
                ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where('sbu_id', $user->sbu_id))
                ->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();

        $sbuId = $actor->hasRole('super_admin') ? (int) $data['sbu_id'] : (int) $actor->sbu_id;
        $deptId = $actor->hasRole('hod') ? (int) $actor->department_id : (int) $data['department_id'];

        $dept = Department::findOrFail($deptId);
        abort_if((int) $dept->sbu_id !== $sbuId, 422, 'Department must belong to the selected SBU.');

        if (! empty($data['project_manager_id'])) {
            $pm = User::findOrFail($data['project_manager_id']);
            abort_unless($this->isolation->assertSameSbu($sbuId, $pm), 422, 'Project Manager must belong to the same SBU.');
        }

        $project = Project::create([
            'sbu_id' => $sbuId,
            'department_id' => $deptId,
            'project_manager_id' => $data['project_manager_id'] ?? null,
            'created_by' => $actor->id,
            'code' => strtoupper($data['code']),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'status' => 'planning',
            'priority' => $data['priority'],
            'progress_percent' => 0,
            'start_date' => $data['start_date'] ?? null,
            'target_end_date' => $data['target_end_date'] ?? null,
        ]);

        if ($project->project_manager_id) {
            $project->members()->syncWithoutDetaching([
                $project->project_manager_id => ['member_role' => 'lead', 'added_by' => $actor->id],
            ]);
        }

        $this->security->log($actor->id, $sbuId, 'project_created', Project::class, $project->id, "Created project {$project->code}.", [], $project->only(['code', 'name', 'priority', 'sbu_id']), $request);

        return redirect()->route('projects.show', $project)->with('success', "Project {$project->code} created.");
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $isEmployee = $request->user()->hasRole('employee');

        $project->load([
            'sbu:id,name',
            'department:id,name',
            'manager:id,name,employee_id',
        ]);

        // Strict isolation: Employees see ONLY their own tasks & milestones, NEVER colleague rosters
        $tasksQuery = $project->tasks()->with('assignee:id,name,employee_id');
        if ($isEmployee) {
            $tasksQuery->where('assigned_to', $request->user()->id);
            $tasks = $tasksQuery->latest()->get();
            $ownMilestoneIds = $tasks->pluck('milestone_id')->filter()->unique()->values();
            $project->setRelation('members', collect());
            $project->setRelation(
                'milestones',
                $ownMilestoneIds->isEmpty()
                    ? collect()
                    : $project->milestones()->whereIn('id', $ownMilestoneIds)->get()
            );
            $candidateMembers = collect();
        } else {
            $project->load(['members:id,employee_id,name,designation', 'milestones']);
            $tasks = $tasksQuery->latest()->get();
            $candidateMembers = User::where('is_active', true)
                ->where('sbu_id', $project->sbu_id)
                ->whereNotIn('id', $project->members->pluck('id'))
                ->orderBy('name')->get(['id', 'employee_id', 'name']);
        }

        return view('projects.show', [
            'project' => $project,
            'tasks' => $tasks,
            'candidateMembers' => $candidateMembers,
            'isEmployee' => $isEmployee,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $data = $request->validated();
        if (! empty($data['project_manager_id'])) {
            $pm = User::findOrFail($data['project_manager_id']);
            abort_unless($this->isolation->assertSameSbu((int) $project->sbu_id, $pm), 422, 'Project Manager must belong to the same SBU.');
        }

        $old = $project->only(['name', 'status', 'priority', 'project_manager_id', 'target_end_date']);
        $project->update($data);

        $this->security->log($request->user()->id, $project->sbu_id, 'project_updated', Project::class, $project->id, "Updated project {$project->code}.", $old, $project->only(array_keys($old)), $request);

        return back()->with('success', "Project {$project->code} updated.");
    }

    public function addMember(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'member_role' => ['required', 'in:lead,contributor,reviewer,observer'],
        ]);

        $candidate = User::findOrFail($validated['user_id']);
        abort_unless($this->isolation->assertSameSbu((int) $project->sbu_id, $candidate), 422, 'Members must belong to the same SBU as the project.');

        $project->members()->syncWithoutDetaching([
            $candidate->id => ['member_role' => $validated['member_role'], 'added_by' => $request->user()->id],
        ]);

        $this->security->log($request->user()->id, $project->sbu_id, 'project_member_added', Project::class, $project->id, "Added {$candidate->employee_id} to {$project->code}.", [], ['user_id' => $candidate->id, 'member_role' => $validated['member_role']], $request);

        return back()->with('success', "{$candidate->name} added to {$project->code}.");
    }

    public function removeMember(Request $request, Project $project, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        $project->members()->detach($user->id);

        $this->security->log($request->user()->id, $project->sbu_id, 'project_member_removed', Project::class, $project->id, "Removed {$user->employee_id} from {$project->code}.", ['user_id' => $user->id], [], $request);

        return back()->with('success', "{$user->name} removed from {$project->code}.");
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $code = $project->code;
        $project->delete(); // Soft delete preserves audit history

        $this->security->log($request->user()->id, $project->sbu_id, 'project_deleted', Project::class, $project->id, "Soft-deleted project {$code}.", [], [], $request);

        return redirect()->route('projects.index')->with('success', "Project {$code} archived.");
    }
}
