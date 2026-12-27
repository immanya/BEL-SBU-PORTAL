@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
    <x-bel-page-header
        :title="$canAssign ? 'Task Management' : 'My Assigned Tasks'"
        :subtitle="$canAssign ? 'Track tasks, subtasks, overdue alerts, private vault uploads, and server-recorded task timers.' : 'Update your assigned tasks, add comments/attachments, and log server-recorded time.'"
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Tasks']]"
    >
        @if ($canAssign && $projects->isNotEmpty())
            <x-slot:actions>
                <button type="button" class="btn btn-bel-primary" data-bs-toggle="modal" data-bs-target="#newTaskModal">
                    <i class="bi bi-plus-lg me-1"></i> Create Task
                </button>
            </x-slot:actions>
        @endif
    </x-bel-page-header>

    <x-bel-card class="mb-4">
        <form method="GET" action="{{ route('tasks.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control bel-input" placeholder="Search task title..."></div>
            <div class="col-md-5 d-flex flex-wrap gap-1">
                @foreach (['' => 'All', 'mine' => 'My Tasks', 'overdue' => 'Overdue', 'completed' => 'Completed'] as $k => $lbl)
                    <a href="{{ route('tasks.index', array_filter(['filter' => $k, 'q' => request('q')])) }}"
                       class="btn btn-sm {{ request('filter', '') === $k ? 'btn-bel-primary' : 'btn-bel-outline' }}">{{ $lbl }}</a>
                @endforeach
            </div>
            <div class="col-md-2 d-grid"><button type="submit" class="btn btn-bel-outline btn-sm">Search</button></div>
        </form>
    </x-bel-card>

    <x-bel-card :flush="true">
        <x-bel-data-table :headers="['Task', 'Project', 'Assignee', 'Priority', 'Status', 'Due Date', 'Progress', 'Action']">
            @forelse ($tasks as $task)
                <tr>
                    <td>
                        <a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-decoration-none">{{ $task->title }}</a>
                        <div class="small bel-text-muted">{{ $task->subtasks_count }} subtask(s) &bull; {{ $task->attachments_count }} file(s)
                            @if ($task->is_overdue)<span class="text-danger fw-bold ms-1">&bull; OVERDUE</span>@endif
                        </div>
                    </td>
                    <td class="small">{{ $task->project?->code }}</td>
                    <td class="small">{{ $task->assignee?->name ?? 'Unassigned' }}</td>
                    <td><x-bel-priority-badge :priority="$task->priority" /></td>
                    <td><x-bel-status-badge :status="$task->status" /></td>
                    <td class="small bel-tabular {{ $task->is_overdue ? 'text-danger fw-bold' : '' }}">{{ $task->due_date?->format('Y-m-d') }}</td>
                    <td class="fw-bold bel-tabular small">{{ $task->progress_percent }}%</td>
                    <td><a href="{{ route('tasks.show', $task) }}" class="btn btn-bel-outline btn-sm py-0 px-2">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><x-bel-empty-state icon="bi-list-check" title="No tasks found" description="No tasks match your current scope or filter." /></td></tr>
            @endforelse
        </x-bel-data-table>
        @if ($tasks->hasPages())
            <div class="p-3 border-top">{{ $tasks->links() }}</div>
        @endif
    </x-bel-card>

    @if ($canAssign && $projects->isNotEmpty())
        <x-bel-modal id="newTaskModal" title="Create & Assign Task">
            <form method="POST" action="{{ route('tasks.store') }}">
                @csrf
                <div class="mb-2"><label class="bel-form-label">Project</label><select name="project_id" class="form-select bel-input" required>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>@endforeach</select></div>
                <div class="mb-2"><label class="bel-form-label">Title</label><input name="title" class="form-control bel-input" required></div>
                <div class="mb-2"><label class="bel-form-label">Description</label><textarea name="description" rows="2" class="form-control bel-input"></textarea></div>
                <div class="row g-2">
                    <div class="col-6"><label class="bel-form-label">Priority</label><select name="priority" class="form-select bel-input"><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option><option value="low">Low</option></select></div>
                    <div class="col-6"><label class="bel-form-label">Due Date</label><input type="date" name="due_date" class="form-control bel-input" required></div>
                </div>
                <div class="text-end mt-3"><button type="submit" class="btn btn-bel-primary">Create Task</button></div>
            </form>
        </x-bel-modal>
    @endif
@endsection
