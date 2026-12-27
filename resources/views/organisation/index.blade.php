@extends('layouts.app')

@section('title', 'Organisation Management')

@section('content')
    <x-bel-page-header
        title="Organisation Management"
        subtitle="Manage Strategic Business Units, departments, employee accounts, CSV imports, and reporting hierarchy."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Organisation']]"
    >
        <x-slot:actions>
            <button type="button" class="btn btn-bel-outline" data-bs-toggle="modal" data-bs-target="#csvImportModal">
                <i class="bi bi-file-earmark-arrow-up me-1"></i> Import CSV
            </button>
            <button type="button" class="btn btn-bel-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                <i class="bi bi-person-plus me-1"></i> Add Employee
            </button>
        </x-slot:actions>
    </x-bel-page-header>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <x-bel-card title="Strategic Business Units" subtitle="SBU-3, SBU-4 & SBU-5 are renameable by Super Admin" icon="bi-building" :flush="true">
                <x-bel-data-table :headers="['Code', 'Name', 'Control']">
                    @foreach ($sbus as $sbu)
                        <tr>
                            <td class="bel-mono fw-semibold">{{ $sbu->code }}</td>
                            <td class="fw-medium">{{ $sbu->name }}</td>
                            <td>
                                @can('rename', $sbu)
                                    <form method="POST" action="{{ route('organisation.sbus.rename', $sbu) }}" class="d-flex gap-1">
                                        @csrf @method('PUT')
                                        <input type="text" name="name" class="form-control form-control-sm bel-input" value="{{ $sbu->name }}" required>
                                        <button type="submit" class="btn btn-bel-outline btn-sm">Save</button>
                                    </form>
                                @else
                                    <x-bel-status-badge status="active" :label="$sbu->is_name_editable ? 'Super Admin Only' : 'Fixed'" />
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-bel-data-table>
            </x-bel-card>
        </div>

        <div class="col-lg-6">
            <x-bel-card title="Departments" subtitle="Scoped to SBU boundary" icon="bi-diagram-2" :flush="true">
                <x-bel-data-table :headers="['Code', 'Department', 'SBU']">
                    @foreach ($departments as $dept)
                        <tr>
                            <td class="bel-mono">{{ $dept->code }}</td>
                            <td>{{ $dept->name }}</td>
                            <td>{{ $dept->sbu?->name }}</td>
                        </tr>
                    @endforeach
                </x-bel-data-table>
            </x-bel-card>
        </div>
    </div>

    <x-bel-card title="Employees & Reporting Hierarchy" :subtitle="$employees->where('is_active', false)->count() . ' pending / inactive account(s) — click Activate to approve'" icon="bi-people" :flush="true">
        <x-bel-data-table :headers="['Employee ID', 'Name', 'Role', 'SBU / Dept', 'Manager', 'Status', 'Action']">
            @foreach ($employees as $emp)
                <tr>
                    <td class="bel-mono fw-semibold">{{ $emp->employee_id }}</td>
                    <td>{{ $emp->name }}<div class="small bel-text-muted">{{ $emp->designation }}</div></td>
                    <td>{{ $emp->role?->name }}</td>
                    <td>{{ $emp->sbu?->name ?? 'System' }}<div class="small bel-text-muted">{{ $emp->department?->name ?? '—' }}</div></td>
                    <td class="bel-mono small">{{ $emp->manager?->employee_id ?? '—' }}</td>
                    <td><x-bel-status-badge :status="$emp->is_active ? 'active' : 'inactive'" /></td>
                    <td>
                        @can('toggleActive', $emp)
                            <form method="POST" action="{{ route('organisation.employees.toggle', $emp) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $emp->is_active ? 'text-danger' : 'text-success' }} border-0 bg-transparent">
                                    {{ $emp->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        @else
                            <span class="text-muted small">—</span>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-bel-data-table>
    </x-bel-card>

    <x-bel-modal id="csvImportModal" title="Import Employees via CSV">
        <form method="POST" action="{{ route('organisation.employees.import') }}" enctype="multipart/form-data">
            @csrf
            <p class="small text-secondary">Columns: <code>employee_id,name,designation,role</code> (max 500 rows, 2 MB). Allowed roles depend on your permission level.</p>
            <input type="file" name="csv_file" class="form-control bel-input mb-3" accept=".csv,.txt" required>
            <div class="text-end"><button type="submit" class="btn btn-bel-primary">Import Employees</button></div>
        </form>
    </x-bel-modal>

    <x-bel-modal id="addEmployeeModal" title="Create Employee Account">
        <form method="POST" action="{{ route('organisation.employees.store') }}">
            @csrf
            <div class="row g-2">
                <div class="col-md-5"><label class="bel-form-label">Employee ID</label><input name="employee_id" class="form-control bel-input" required></div>
                <div class="col-md-7"><label class="bel-form-label">Full Name</label><input name="name" class="form-control bel-input" required></div>
                <div class="col-md-6"><label class="bel-form-label">Designation</label><input name="designation" class="form-control bel-input"></div>
                <div class="col-md-6"><label class="bel-form-label">Role</label>
                    <select name="role_slug" class="form-select bel-input" required>
                        @foreach ($roles as $r)
                            <option value="{{ $r->slug }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="text-end mt-3"><button type="submit" class="btn btn-bel-primary">Create Account</button></div>
        </form>
    </x-bel-modal>
@endsection
