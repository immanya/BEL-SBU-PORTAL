@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
    <x-bel-page-header
        title="Immutable Audit Logs"
        subtitle="Tamper-resistant security & change history covering authentication, RBAC violations, CRUD, timers, mail metadata, and exports."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Audit Logs']]"
    >
        <x-slot:actions>
            <a href="{{ route('audit-logs.export', request()->query()) }}" class="btn btn-bel-outline">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
        </x-slot:actions>
    </x-bel-page-header>

    <x-bel-card class="mb-4">
        <form method="GET" action="{{ route('audit-logs.page') }}" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="bel-form-label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="form-control bel-input" placeholder="Description or IP..."></div>
            <div class="col-md-3"><label class="bel-form-label">Event Type</label>
                <select name="event_type" class="form-select bel-input">
                    <option value="">All Events</option>
                    @foreach ($eventTypes as $evt)<option value="{{ $evt }}" @selected(request('event_type') === $evt)>{{ $evt }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-2"><label class="bel-form-label">From</label><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control bel-input"></div>
            <div class="col-6 col-md-2"><label class="bel-form-label">To</label><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control bel-input"></div>
            <div class="col-md-2 d-grid"><button type="submit" class="btn btn-bel-primary">Filter</button></div>
        </form>
    </x-bel-card>

    <x-bel-card :flush="true">
        <x-bel-data-table :headers="['Timestamp', 'Actor', 'Event', 'SBU', 'Description', 'IP']">
            @forelse ($logs as $log)
                <tr>
                    <td class="small bel-tabular text-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td class="bel-mono small fw-semibold">{{ $log->actor?->employee_id ?? 'system' }}</td>
                    <td><span class="bel-badge bel-badge-navy bel-badge-no-dot">{{ $log->event_type }}</span></td>
                    <td class="small">{{ $log->sbu?->name ?? 'System' }}</td>
                    <td class="small">{{ $log->description }}</td>
                    <td class="bel-mono small bel-text-muted">{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-bel-empty-state icon="bi-journal-text" title="No audit logs found" description="Try clearing your filters." /></td></tr>
            @endforelse
        </x-bel-data-table>
        @if ($logs->hasPages())
            <div class="p-3 border-top">{{ $logs->links() }}</div>
        @endif
    </x-bel-card>
@endsection
