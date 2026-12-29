<?php

namespace App\Http\Controllers;

use App\Http\Requests\Organisation\ImportEmployeesCsvRequest;
use App\Http\Requests\Organisation\RenameSbuRequest;
use App\Http\Requests\Organisation\StoreEmployeeRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\Sbu;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrganisationController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $isSuper = $actor->hasRole('super_admin');

        $sbus = Sbu::query()
            ->when(! $isSuper, fn ($q) => $q->where('id', $actor->sbu_id))
            ->orderBy('id')
            ->get();

        $departments = Department::with('sbu:id,name')
            ->when(! $isSuper, fn ($q) => $q->where('sbu_id', $actor->sbu_id))
            ->orderBy('sbu_id')
            ->orderBy('code')
            ->get();

        $employees = User::with(['role:id,slug,name', 'sbu:id,name', 'department:id,name', 'manager:id,employee_id,name'])
            ->when(! $isSuper, fn ($q) => $q->where('sbu_id', $actor->sbu_id))
            ->orderBy('employee_id')
            ->get();

        return view('organisation.index', [
            'sbus' => $sbus,
            'departments' => $departments,
            'employees' => $employees,
            'roles' => Role::orderByDesc('hierarchy_level')->get(['id', 'slug', 'name']),
        ]);
    }

    public function renameSbu(RenameSbuRequest $request, Sbu $sbu): RedirectResponse
    {
        Gate::authorize('rename', $sbu);

        $old = ['name' => $sbu->name, 'description' => $sbu->description];
        $new = [
            'name' => trim($request->string('name')->toString()),
            'description' => $request->string('description')->trim()->toString() ?: $sbu->description,
        ];

        $sbu->update($new);

        $this->security->log(
            $request->user()->id, $sbu->id, 'sbu_renamed', Sbu::class, $sbu->id,
            "Renamed {$sbu->code} from '{$old['name']}' to '{$new['name']}'.", $old, $new, $request
        );

        return back()->with('success', "SBU {$sbu->code} renamed to '{$new['name']}'.");
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuper = $actor->hasRole('super_admin');

        $validated = $request->validate([
            'sbu_id' => [$isSuper ? 'required' : 'prohibited', 'exists:sbus,id'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        // Server enforces actor's SBU boundary (never trust client sbu_id for SBU Admin)
        $sbuId = $isSuper ? (int) $validated['sbu_id'] : (int) $actor->sbu_id;
        $code = strtoupper($validated['code']);

        abort_if(Department::where('sbu_id', $sbuId)->where('code', $code)->exists(), 422, 'Department code already exists in this SBU.');

        $dept = Department::create([
            'sbu_id' => $sbuId,
            'code' => $code,
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        $this->security->log($actor->id, $sbuId, 'department_created', Department::class, $dept->id, "Created department {$dept->code}.", [], $dept->only(['sbu_id', 'code', 'name']), $request);

        return back()->with('success', "Department {$dept->code} created.");
    }

    public function storeEmployee(StoreEmployeeRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuper = $actor->hasRole('super_admin');
        $data = $request->validated();

        $role = Role::where('slug', $data['role_slug'])->firstOrFail();
        $sbuId = $isSuper ? ($data['sbu_id'] ?? null) : $actor->sbu_id;

        if (! empty($data['department_id'])) {
            $dept = Department::findOrFail($data['department_id']);
            abort_if($sbuId !== null && (int) $dept->sbu_id !== (int) $sbuId, 422, 'Department must belong to the selected SBU.');
        }
        if (! empty($data['manager_id'])) {
            $mgr = User::findOrFail($data['manager_id']);
            abort_if(! $isSuper && $mgr->sbu_id !== $actor->sbu_id, 422, 'Reporting manager must belong to your SBU.');
        }

        // Generate a strong one-time temporary password (forced change on first login)
        $tempPassword = Str::password(14, letters: true, numbers: true, symbols: true, spaces: false);

        $user = User::create([
            'employee_id' => strtoupper($data['employee_id']),
            'name' => trim($data['name']),
            'email' => $data['email'] ?? null,
            'designation' => $data['designation'] ?? null,
            'role_id' => $role->id,
            'sbu_id' => $sbuId,
            'department_id' => $data['department_id'] ?? null,
            'manager_id' => $data['manager_id'] ?? null,
            'password' => Hash::make($tempPassword),
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $this->security->log($actor->id, $sbuId, 'employee_created', User::class, $user->id, "Created employee {$user->employee_id} ({$role->slug}).", [], ['employee_id' => $user->employee_id, 'role' => $role->slug], $request);

        return back()->with('success', "Employee {$user->employee_id} created. One-time temporary password (copy now, shown once): {$tempPassword}");
    }

    public function toggleEmployeeActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $newState = ! $user->is_active;
        $user->update(['is_active' => $newState]);

        $this->security->log(
            $request->user()->id, $user->sbu_id,
            $newState ? 'employee_activated' : 'employee_deactivated',
            User::class, $user->id,
            "{$user->employee_id} set to " . ($newState ? 'active' : 'inactive') . '.',
            ['is_active' => ! $newState], ['is_active' => $newState], $request
        );

        return back()->with('success', "{$user->employee_id} is now " . ($newState ? 'active' : 'inactive') . '.');
    }

    public function importEmployeesCsv(ImportEmployeesCsvRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuper = $actor->hasRole('super_admin');
        $allowedRoles = $isSuper ? ['sbu_admin', 'hod', 'project_manager', 'employee'] : ['hod', 'project_manager', 'employee'];
        $rolesMap = Role::whereIn('slug', $allowedRoles)->pluck('id', 'slug');

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $imported = 0;
        $skipped = [];
        $lineNum = 0;
        $maxRows = 500;

        DB::transaction(function () use ($handle, &$imported, &$skipped, &$lineNum, $maxRows, $actor, $rolesMap) {
            while (($row = fgetcsv($handle)) !== false && $lineNum <= $maxRows) {
                $lineNum++;
                if (count($row) < 2) {
                    continue;
                }
                $empId = strtoupper(trim(ltrim($row[0], "\xEF\xBB\xBF"))); // Strip Excel UTF-8 BOM
                $name = trim($row[1]);
                $designation = trim($row[2] ?? '');
                $roleSlug = strtolower(trim($row[3] ?? 'employee'));

                if ($lineNum === 1 && in_array(strtolower($empId), ['employee_id', 'emp_id', 'empid'], true)) {
                    continue;
                }
                if (! preg_match('/^[A-Za-z0-9._-]{2,40}$/', $empId) || $name === '' || ! isset($rolesMap[$roleSlug])) {
                    $skipped[] = "Line {$lineNum}: invalid ID, name, or disallowed role.";
                    continue;
                }
                if (User::where('employee_id', $empId)->exists()) {
                    $skipped[] = "Line {$lineNum}: {$empId} already exists.";
                    continue;
                }

                User::create([
                    'employee_id' => $empId,
                    'name' => Str::limit($name, 150, ''),
                    'designation' => $designation ? Str::limit($designation, 120, '') : null,
                    'role_id' => $rolesMap[$roleSlug],
                    'sbu_id' => $actor->sbu_id, // Forced server-side to actor's SBU
                    'password' => Hash::make(Str::password(14, letters: true, numbers: true, symbols: true, spaces: false)),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $imported++;
            }
        });
        fclose($handle);

        $this->security->log($actor->id, $actor->sbu_id, 'employees_csv_imported', User::class, null, "CSV imported {$imported} user(s); skipped " . count($skipped) . '.', [], ['imported' => $imported, 'skipped' => count($skipped)], $request);

        return back()->with('success', "Imported {$imported} employee(s). Skipped: " . count($skipped) . '. All new accounts require first-login password change.');
    }
}
