<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\Sbu;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function showRegistrationForm(): View
    {
        return view('auth.register', [
            'sbus' => Sbu::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']),
            'departments' => Department::where('is_active', true)->orderBy('sbu_id')->orderBy('name')->get(['id', 'sbu_id', 'code', 'name']),
            'minPasswordLength' => (int) config('bel.security.password_min_length', 10),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $minLen = (int) config('bel.security.password_min_length', 10);

        // Normalize Employee ID before uniqueness validation
        $request->merge([
            'employee_id' => strtoupper(trim((string) $request->input('employee_id', ''))),
            'email' => trim((string) $request->input('email', '')) ?: null,
        ]);

        $validated = $request->validate([
            'employee_id' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'designation' => ['nullable', 'string', 'max:120'],
            'sbu_id' => ['required', 'integer', 'exists:sbus,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'password' => ['required', 'confirmed', Password::min($minLen)->mixedCase()->numbers()->symbols()],
        ]);

        $sbu = Sbu::where('id', $validated['sbu_id'])->where('is_active', true)->firstOrFail();

        $departmentId = null;
        if (! empty($validated['department_id'])) {
            $dept = Department::where('id', $validated['department_id'])
                ->where('sbu_id', $sbu->id)
                ->where('is_active', true)
                ->first();

            if (! $dept) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['department_id' => 'Selected department does not belong to the chosen SBU.']);
            }
            $departmentId = $dept->id;
        }

        // CRITICAL SECURITY: Always force lowest-privilege role & INACTIVE state server-side.
        // Client-submitted role_id / role_slug / is_active values are never trusted.
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $user = User::create([
            'employee_id' => $validated['employee_id'],
            'name' => trim($validated['name']),
            'email' => $validated['email'] ?? null,
            'designation' => ! empty($validated['designation']) ? trim($validated['designation']) : null,
            'role_id' => $employeeRole->id,
            'sbu_id' => $sbu->id,
            'department_id' => $departmentId,
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => false, // Pending Super Admin / SBU Admin approval
        ]);

        $this->security->log(
            $user->id,
            $user->sbu_id,
            'account_registration_requested',
            User::class,
            $user->id,
            "Self-registration request submitted for {$user->employee_id} ({$sbu->name}) — pending admin approval.",
            [],
            ['employee_id' => $user->employee_id, 'sbu_id' => $sbu->id, 'role' => 'employee', 'is_active' => false],
            $request
        );

        return redirect()->route('login')
            ->with('success', "Account request submitted for {$user->employee_id}. Please wait for your SBU Admin or Super Admin to activate your account before signing in.");
    }
}
