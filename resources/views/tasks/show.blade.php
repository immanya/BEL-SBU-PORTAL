@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <x-bel-page-header
        :title="$task->title"
        :subtitle="($task->project?->code ?? '') . ' • Due ' . ($task->due_date?->format('Y-m-d') ?? '—')"
        :breadcrumbs="[['label' => 'Tasks', 'url' => route('tasks.index')], ['label' => '#' . $task->id]]"
    >
        <x-slot:actions>
            <x-bel-priority-badge :priority="$task->priority" />
            <x-bel-status-badge :status="$task->status" />
        </x-slot:actions>
    </x-bel-page-header>

    <div class="row g-4">
        <div class="col-lg-7">
            <x-bel-card title="Update Progress & Comment" icon="bi-sliders" class="mb-4">
                <form method="POST" action="{{ route('tasks.progress', $task) }}">
                    @csrf @method('PATCH')
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6"><label class="bel-form-label">Status</label>
                            <select name="status" class="form-select bel-input" required>
                                @foreach (['pending','in_progress','in_review','completed','blocked'] as $st)
                                    <option value="{{ $st }}" @selected($task->status === $st)>{{ ucwords(str_replace('_',' ',$st)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6"><label class="bel-form-label">Progress %</label><input type="number" name="progress_percent" min="0" max="100" value="{{ $task->progress_percent }}" class="form-control bel-input" required></div>
                    </div>
                    <div class="mb-3"><label class="bel-form-label">Comment / Update Note</label><textarea name="comment" rows="2" class="form-control bel-input"></textarea></div>
                    <button type="submit" class="btn btn-bel-primary btn-sm">Save Progress</button>
                </form>
            </x-bel-card>

            <x-bel-card title="Private Vault Attachments ({{ $task->attachments->count() }})" icon="bi-paperclip" class="mb-4">
                <form method="POST" action="{{ route('tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                    @csrf
                    <input type="file" name="attachment" class="form-control form-control-sm bel-input" required>
                    <button type="submit" class="btn btn-bel-outline btn-sm text-nowrap">Upload</button>
                </form>
                <ul class="list-unstyled small mb-0">
                    @forelse ($task->attachments as $att)
                        <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><i class="bi bi-file-earmark-lock2 text-primary me-1"></i>{{ $att->original_name }} <span class="bel-text-muted">({{ number_format($att->file_size / 1024, 1) }} KB)</span></span>
                            <a href="{{ route('attachments.download', $att) }}" class="btn btn-bel-outline btn-sm py-0 px-2">Download</a>
                        </li>
                    @empty
                        <li class="text-muted">No files uploaded yet.</li>
                    @endforelse
                </ul>
            </x-bel-card>

            <x-bel-card title="Task History" icon="bi-clock-history">
                <ul class="list-unstyled small mb-0">
                    @foreach ($task->updates as $u)
                        <li class="py-2 border-bottom">
                            <strong>{{ $u->user?->name }}</strong> &bull; <span class="bel-text-muted">{{ $u->update_type }} &bull; {{ $u->created_at?->diffForHumans() }}</span>
                            @if ($u->old_value || $u->new_value)<div><code>{{ $u->old_value }}</code> &rarr; <code>{{ $u->new_value }}</code></div>@endif
                            @if ($u->comment)<div class="text-secondary mt-1">{{ $u->comment }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </x-bel-card>
        </div>

        <div class="col-lg-5">
            {{-- Server-Recorded Task Timer (`task_time_logs`) --}}
            <x-bel-card title="Task Timer (Server-Recorded)" subtitle="Elapsed duration is calculated strictly on the server." icon="bi-stopwatch" class="mb-4">
                @php
                    $th = intdiv($totalSeconds, 3600);
                    $tm = intdiv($totalSeconds % 3600, 60);
                    $ts = $totalSeconds % 60;
                @endphp
                <div class="fs-4 fw-bold bel-tabular mb-3">{{ sprintf('%02d:%02d:%02d', $th, $tm, $ts) }} <span class="small fw-normal bel-text-muted">total logged</span></div>

                @can('trackTime', $task)
                    @if ($activeTimer)
                        <div class="bel-alert bel-alert-info mb-2">
                            <i class="bi bi-record-circle text-danger mt-1"></i>
                            <div>Timer running since <strong>{{ $activeTimer->started_at->format('H:i:s') }}</strong>.</div>
                        </div>
                        <form method="POST" action="{{ route('tasks.timer.stop', [$task, $activeTimer]) }}">
                            @csrf
                            <input type="text" name="note" class="form-control form-control-sm bel-input mb-2" placeholder="Optional work note...">
                            <button type="submit" class="btn btn-danger btn-sm w-100"><i class="bi bi-stop-fill me-1"></i> Stop Timer</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('tasks.timer.start', $task) }}">
                            @csrf
                            <button type="submit" class="btn btn-bel-primary btn-sm w-100"><i class="bi bi-play-fill me-1"></i> Start Server Timer</button>
                        </form>
                    @endif
                @endcan

                <ul class="list-unstyled small mt-3 mb-0">
                    @foreach ($task->timeLogs->take(5) as $log)
                        <li class="d-flex justify-content-between py-1 border-bottom">
                            <span>{{ $log->user?->name }} &bull; {{ $log->started_at->format('M d H:i') }}</span>
                            <span class="bel-tabular fw-semibold">{{ $log->isRunning() ? 'Running' : $log->formatted_duration }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-bel-card>

            @can('reassign', $task)
                <x-bel-card title="Manager Controls" icon="bi-shield-check">
                    <form method="POST" action="{{ route('tasks.reassign', $task) }}" class="mb-3">
                        @csrf @method('PATCH')
                        <label class="bel-form-label">Reassign Task</label>
                        <div class="d-flex gap-1">
                            <select name="assigned_to" class="form-select form-select-sm bel-input" required>
                                @foreach ($candidates as $c)<option value="{{ $c->id }}" @selected($task->assigned_to === $c->id)>{{ $c->name }}</option>@endforeach
                            </select>
                            <button type="submit" class="btn btn-bel-outline btn-sm">Assign</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('tasks.due-date', $task) }}" class="mb-3">
                        @csrf @method('PATCH')
                        <label class="bel-form-label">Change Due Date</label>
                        <div class="d-flex gap-1">
                            <input type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}" class="form-control form-control-sm bel-input" required>
                            <button type="submit" class="btn btn-bel-outline btn-sm">Save</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Archive Task</button>
                    </form>
                </x-bel-card>
            @endcan
        </div>
    </div>
@endsection
