@extends('layouts.app')

@section('title', 'Milestones Timeline')

@section('content')
    <x-bel-page-header
        title="Milestones Timeline"
        subtitle="Track gate reviews, target dates, completion status, and project schedule health."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Milestones']]"
    >
        @if ($canManage && $projects->isNotEmpty())
            <x-slot:actions>
                <button type="button" class="btn btn-bel-primary" data-bs-toggle="modal" data-bs-target="#newMilestoneModal">
                    <i class="bi bi-plus-lg me-1"></i> Add Milestone
                </button>
            </x-slot:actions>
        @endif
    </x-bel-page-header>

    <x-bel-card class="mb-4">
        <form method="GET" action="{{ route('milestones.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="bel-form-label">Project</label>
                <select name="project_id" class="form-select bel-input">
                    <option value="">All Permitted Projects</option>
                    @foreach ($projects as $p)
                        <option value="{{ $p->id }}" @selected((int) request('project_id') === $p->id)>{{ $p->code }} — {{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><label class="bel-form-label">Status</label>
                <select name="status" class="form-select bel-input">
                    <option value="">All Statuses</option>
                    @foreach (['pending','in_progress','at_risk','completed'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_',' ',$st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-grid"><button type="submit" class="btn btn-bel-outline">Filter</button></div>
        </form>
    </x-bel-card>

    <div class="row g-3">
        @forelse ($milestones as $ms)
            <div class="col-md-6 col-xl-4">
                <x-bel-card :hover="true" class="h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="bel-mono small text-primary fw-semibold">{{ $ms->project?->code }}</span>
                        <x-bel-status-badge :status="$ms->status" />
                    </div>
                    <h2 class="h6 fw-bold mb-1">{{ $ms->title }}</h2>
                    @if ($ms->description)
                        <p class="small text-secondary mb-2">{{ $ms->description }}</p>
                    @endif
                    <div class="small bel-text-muted mb-3">
                        <i class="bi bi-calendar-event me-1"></i> Due: <strong class="bel-tabular">{{ $ms->due_date?->format('Y-m-d') }}</strong>
                        @if ($ms->completed_date)
                            <div class="text-success mt-1"><i class="bi bi-check2-circle me-1"></i> Completed {{ $ms->completed_date->format('Y-m-d') }}</div>
                        @endif
                    </div>

                    @if ($canManage)
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <form method="POST" action="{{ route('milestones.update', $ms) }}" class="d-flex gap-1">
                                @csrf @method('PUT')
                                <input type="hidden" name="title" value="{{ $ms->title }}">
                                <input type="hidden" name="description" value="{{ $ms->description }}">
                                <input type="hidden" name="due_date" value="{{ $ms->due_date?->format('Y-m-d') }}">
                                <input type="hidden" name="sort_order" value="{{ $ms->sort_order }}">
                                <input type="hidden" name="status" value="{{ $ms->status === 'completed' ? 'in_progress' : 'completed' }}">
                                <button type="submit" class="btn btn-bel-outline btn-sm py-0 px-2">
                                    {{ $ms->status === 'completed' ? 'Reopen' : 'Mark Complete' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('milestones.destroy', $ms) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm text-danger border-0 bg-transparent p-0" aria-label="Archive milestone"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endif
                </x-bel-card>
            </div>
        @empty
            <div class="col-12">
                <x-bel-card><x-bel-empty-state icon="bi-flag" title="No milestones found" description="Create a milestone on any permitted project to track delivery gates." /></x-bel-card>
            </div>
        @endforelse
    </div>

    @if ($canManage && $projects->isNotEmpty())
        <x-bel-modal id="newMilestoneModal" title="Add Project Milestone">
            <form method="POST" action="{{ route('milestones.store') }}">
                @csrf
                <div class="mb-2"><label class="bel-form-label">Project</label>
                    <select name="project_id" class="form-select bel-input" required>
                        @foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-2"><label class="bel-form-label">Title</label><input name="title" class="form-control bel-input" required></div>
                <div class="mb-2"><label class="bel-form-label">Description</label><textarea name="description" rows="2" class="form-control bel-input"></textarea></div>
                <div class="row g-2">
                    <div class="col-7"><label class="bel-form-label">Due Date</label><input type="date" name="due_date" class="form-control bel-input" required></div>
                    <div class="col-5"><label class="bel-form-label">Order</label><input type="number" name="sort_order" value="0" min="0" class="form-control bel-input"></div>
                </div>
                <div class="text-end mt-3"><button type="submit" class="btn btn-bel-primary">Save Milestone</button></div>
            </form>
        </x-bel-modal>
    @endif
@endsection
