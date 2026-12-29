@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <x-bel-page-header
        title="Projects"
        subtitle="SBU- and department-scoped projects with PM ownership, membership, priority, and live task roll-up."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Projects']]"
    >
        @can('create', \App\Models\Project::class)
            <x-slot:actions>
                <button type="button" class="btn btn-bel-primary" data-bs-toggle="modal" data-bs-target="#newProjectModal">
                    <i class="bi bi-plus-lg me-1"></i> Create Project
                </button>
            </x-slot:actions>
        @endcan
    </x-bel-page-header>

    <x-bel-card class="mb-4">
        <form method="GET" action="{{ route('projects.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4"><label class="bel-form-label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="form-control bel-input" placeholder="Code or name..."></div>
            <div class="col-6 col-md-3"><label class="bel-form-label">Status</label>
                <select name="status" class="form-select bel-input">
                    <option value="">All Statuses</option>
                    @foreach (['planning','active','on_hold','completed','cancelled'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_',' ',$st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3"><label class="bel-form-label">Priority</label>
                <select name="priority" class="form-select bel-input">
                    <option value="">All Priorities</option>
                    @foreach (['low','medium','high','critical'] as $pr)
                        <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ ucfirst($pr) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid"><button type="submit" class="btn btn-bel-outline">Filter</button></div>
        </form>
    </x-bel-card>

    <x-bel-card :flush="true">
        @if ($isEmployee)
            <x-bel-data-table :headers="['Code', 'My Assigned Project', 'Priority', 'Status', 'Action']">
                @forelse ($projects as $project)
                    <tr>
                        <td class="bel-mono fw-semibold">{{ $project->code }}</td>
                        <td><a href="{{ route('projects.show', $project) }}" class="fw-semibold text-decoration-none">{{ $project->name }}</a></td>
                        <td><x-bel-priority-badge :priority="$project->priority" /></td>
                        <td><x-bel-status-badge :status="$project->status" /></td>
                        <td><a href="{{ route('projects.show', $project) }}" class="btn btn-bel-outline btn-sm py-0 px-2">View My Tasks</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-bel-empty-state icon="bi-kanban" title="No assigned projects" description="Projects appear here once tasks are assigned to you." /></td></tr>
                @endforelse
            </x-bel-data-table>
        @else
            <x-bel-data-table :headers="['Code', 'Project', 'SBU / Dept', 'PM', 'Priority', 'Status', 'Progress', 'Action']">
                @forelse ($projects as $project)
                    <tr>
                        <td class="bel-mono fw-semibold">{{ $project->code }}</td>
                        <td><a href="{{ route('projects.show', $project) }}" class="fw-semibold text-decoration-none">{{ $project->name }}</a><div class="small bel-text-muted">{{ $project->members_count }} member(s)</div></td>
                        <td class="small">{{ $project->sbu?->name }}<div class="bel-text-muted">{{ $project->department?->name }}</div></td>
                        <td class="small">{{ $project->manager?->name ?? 'Unassigned' }}</td>
                        <td><x-bel-priority-badge :priority="$project->priority" /></td>
                        <td><x-bel-status-badge :status="$project->status" /></td>
                        <td style="min-width:130px;"><x-bel-progress-bar :value="$project->progress_percent" /></td>
                        <td><a href="{{ route('projects.show', $project) }}" class="btn btn-bel-outline btn-sm py-0 px-2">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-bel-empty-state icon="bi-kanban" title="No projects found" description="No projects match your current scope or filter criteria." /></td></tr>
                @endforelse
            </x-bel-data-table>
        @endif
        @if ($projects->hasPages())
            <div class="p-3 border-top">{{ $projects->links() }}</div>
        @endif
    </x-bel-card>

    @can('create', \App\Models\Project::class)
        <x-bel-modal id="newProjectModal" title="Create New Project">
            <form method="POST" action="{{ route('projects.store') }}">
                @csrf
                <div class="row g-2">
                    <div class="col-md-4"><label class="bel-form-label">Code</label><input name="code" class="form-control bel-input" required></div>
                    <div class="col-md-8"><label class="bel-form-label">Project Name</label><input name="name" class="form-control bel-input" required></div>
                    @if ($sbus->isNotEmpty())
                        <div class="col-md-6"><label class="bel-form-label">SBU</label><select name="sbu_id" class="form-select bel-input" required>@foreach($sbus as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    @endif
                    @if (!auth()->user()->hasRole('hod'))
                        <div class="col-md-6"><label class="bel-form-label">Department</label><select name="department_id" class="form-select bel-input" required>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    @endif
                    <div class="col-md-6"><label class="bel-form-label">Project Manager</label><select name="project_manager_id" class="form-select bel-input"><option value="">Unassigned</option>@foreach($managers as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->employee_id }})</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="bel-form-label">Priority</label><select name="priority" class="form-select bel-input"><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option><option value="low">Low</option></select></div>
                    <div class="col-md-3"><label class="bel-form-label">Target Date</label><input type="date" name="target_end_date" class="form-control bel-input"></div>
                </div>
                <div class="text-end mt-3"><button type="submit" class="btn btn-bel-primary">Create Project</button></div>
            </form>
        </x-bel-modal>
    @endcan
@endsection
