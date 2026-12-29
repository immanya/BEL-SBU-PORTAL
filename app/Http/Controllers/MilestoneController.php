<?php

namespace App\Http\Controllers;

use App\Http\Requests\Milestones\StoreMilestoneRequest;
use App\Http\Requests\Milestones\UpdateMilestoneRequest;
use App\Models\Milestone;
use App\Models\Project;
use App\Services\AuthSecurityService;
use App\Services\SbuIsolationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MilestoneController extends Controller
{
    public function __construct(
        private readonly SbuIsolationService $isolation,
        private readonly AuthSecurityService $security
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $projectsQuery = Project::query()->orderBy('code');
        $this->isolation->scopeProjects($projectsQuery, $user);
        $projects = $projectsQuery->get(['id', 'code', 'name', 'sbu_id']);

        $query = Milestone::with('project:id,code,name,sbu_id')
            ->whereIn('project_id', $projects->pluck('id'))
            ->orderBy('due_date')
            ->orderBy('sort_order');

        // Employees see ONLY milestones tied to their own assigned tasks
        if ($user->hasRole('employee')) {
            $ownMilestoneIds = \App\Models\Task::where('assigned_to', $user->id)
                ->whereNotNull('milestone_id')
                ->pluck('milestone_id')
                ->unique();
            $query->whereIn('id', $ownMilestoneIds);
        }

        if ($request->filled('project_id')) {
            $projectId = (int) $request->input('project_id');
            abort_unless($projects->pluck('id')->contains($projectId), 403, 'Project outside your permitted scope.');
            $query->where('project_id', $projectId);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('milestones.index', [
            'milestones' => $query->get(),
            'projects' => $projects,
            'canManage' => ! $user->hasRole('employee'),
        ]);
    }

    public function store(StoreMilestoneRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $project = Project::findOrFail($data['project_id']);
        Gate::authorize('update', $project);

        $milestone = Milestone::create([
            'project_id' => $project->id,
            'created_by' => $request->user()->id,
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'],
            'status' => 'pending',
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        $this->security->log(
            $request->user()->id, $project->sbu_id, 'milestone_created',
            Milestone::class, $milestone->id,
            "Created milestone '{$milestone->title}' on {$project->code}.",
            [], $milestone->only(['project_id', 'title', 'due_date']), $request
        );

        return back()->with('success', "Milestone '{$milestone->title}' created.");
    }

    public function update(UpdateMilestoneRequest $request, Milestone $milestone): RedirectResponse
    {
        $project = $milestone->project;
        abort_if(! $project, 404);
        Gate::authorize('update', $project);

        $data = $request->validated();
        $old = $milestone->only(['title', 'due_date', 'status', 'sort_order']);

        $milestone->update([
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'],
            'status' => $data['status'],
            'sort_order' => (int) ($data['sort_order'] ?? $milestone->sort_order),
            'completed_date' => $data['status'] === 'completed' ? ($milestone->completed_date ?? now()->toDateString()) : null,
        ]);

        $this->security->log(
            $request->user()->id, $project->sbu_id, 'milestone_updated',
            Milestone::class, $milestone->id,
            "Updated milestone '{$milestone->title}' ({$milestone->status}).",
            $old, $milestone->only(array_keys($old)), $request
        );

        return back()->with('success', "Milestone '{$milestone->title}' updated.");
    }

    public function destroy(Request $request, Milestone $milestone): RedirectResponse
    {
        $project = $milestone->project;
        abort_if(! $project, 404);
        Gate::authorize('update', $project);

        $title = $milestone->title;
        $milestone->delete();

        $this->security->log(
            $request->user()->id, $project->sbu_id, 'milestone_deleted',
            Milestone::class, $milestone->id,
            "Soft-deleted milestone '{$title}' on {$project->code}.",
            [], [], $request
        );

        return back()->with('success', "Milestone '{$title}' archived.");
    }
}
