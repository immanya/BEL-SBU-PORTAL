@extends('layouts.app')

@section('title', $project->code . ' — ' . $project->name)

@section('content')
    <x-bel-page-header
        :title="$project->name"
        :subtitle="$project->code . ' • ' . ($project->sbu?->name ?? '') . ' / ' . ($project->department?->name ?? '')"
        :breadcrumbs="[['label' => 'Projects', 'url' => route('projects.index')], ['label' => $project->code]]"
    >
        <x-slot:actions>
            <x-bel-priority-badge :priority="$project->priority" />
            <x-bel-status-badge :status="$project->status" />
        </x-slot:actions>
    </x-bel-page-header>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <x-bel-card title="Overview & Progress" icon="bi-info-circle">
                <p class="small text-secondary mb-3">{{ $project->description ?? 'No description provided.' }}</p>
                <x-bel-progress-bar label="Overall Progress" :value="$project->progress_percent" size="lg" />
                <div class="row g-2 small mt-3 text-secondary">
                    <div class="col-sm-4"><strong>Project Manager:</strong> {{ $project->manager?->name ?? 'Unassigned' }}</div>
                    <div class="col-sm-4"><strong>Start:</strong> {{ $project->start_date?->format('Y-m-d') ?? '—' }}</div>
                    <div class="col-sm-4"><strong>Target:</strong> {{ $project->target_end_date?->format('Y-m-d') ?? '—' }}</div>
                </div>
            </x-bel-card>
        </div>

        <div class="col-lg-4">
            <x-bel-card title="Project Members ({{ $project->members->count() }})" icon="bi-people">
                <ul class="list-unstyled small mb-3">
                    @foreach ($project->members as $member)
                        <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><strong>{{ $member->name }}</strong> <span class="bel-text-muted">({{ $member->pivot->member_role }})</span></span>
                            @can('manageMembers', $project)
                                <form method="POST" action="{{ route('projects.members.remove', [$project, $member]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm text-danger border-0 bg-transparent p-0" aria-label="Remove"><i class="bi bi-x-lg"></i></button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
                @can('manageMembers', $project)
                    @if ($candidateMembers->isNotEmpty())
                        <form method="POST" action="{{ route('projects.members.add', $project) }}" class="d-flex gap-1">
                            @csrf
                            <select name="user_id" class="form-select form-select-sm bel-input" required>
                                @foreach ($candidateMembers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                            </select>
                            <input type="hidden" name="member_role" value="contributor">
                            <button type="submit" class="btn btn-bel-primary btn-sm">Add</button>
                        </form>
                    @endif
                @endcan
            </x-bel-card>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <x-bel-card title="Milestones ({{ $project->milestones->count() }})" icon="bi-flag" :flush="true">
                <x-bel-data-table :headers="['Title', 'Due', 'Status']">
                    @forelse ($project->milestones as $ms)
                        <tr><td>{{ $ms->title }}</td><td class="small bel-tabular">{{ $ms->due_date?->format('Y-m-d') }}</td><td><x-bel-status-badge :status="$ms->status" /></td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center small text-muted py-3">No milestones yet.</td></tr>
                    @endforelse
                </x-bel-data-table>
            </x-bel-card>
        </div>
        <div class="col-lg-7">
            <x-bel-card title="Tasks ({{ $tasks->count() }})" icon="bi-list-check" :flush="true">
                <x-bel-data-table :headers="['Title', 'Assignee', 'Status', 'Progress']">
                    @forelse ($tasks as $task)
                        <tr><td>{{ $task->title }}</td><td class="small">{{ $task->assignee?->name ?? 'Unassigned' }}</td><td><x-bel-status-badge :status="$task->status" /></td><td class="fw-bold bel-tabular">{{ $task->progress_percent }}%</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center small text-muted py-3">No visible tasks yet.</td></tr>
                    @endforelse
                </x-bel-data-table>
            </x-bel-card>
        </div>
    </div>
@endsection
