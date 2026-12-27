<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminSecurityController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function permissionsPage(): View
    {
        $roles = Role::with('permissions:id,slug')
            ->orderByDesc('hierarchy_level')
            ->get();

        $permissions = Permission::orderBy('group')->orderBy('id')->get()->groupBy('group');

        $activeSessions = DB::table('sessions')
            ->leftJoin('users', 'sessions.user_id', '=', 'users.id')
            ->select('sessions.id', 'sessions.ip_address', 'sessions.user_agent', 'sessions.last_activity', 'users.employee_id', 'users.name')
            ->orderByDesc('sessions.last_activity')
            ->limit(30)
            ->get();

        return view('settings.permissions', [
            'roles' => $roles,
            'permissionGroups' => $permissions,
            'activeSessions' => $activeSessions,
            'lockdownMode' => (bool) SystemSetting::getValue('lockdown_mode', false),
            'ipAllowlist' => (string) SystemSetting::getValue('ip_allowlist', ''),
            'passwordExpiryDays' => (int) SystemSetting::getValue('password_expiry_days', 0),
        ]);
    }

    public function updatePermissions(Request $request): RedirectResponse
    {
        $matrix = $request->input('matrix', []); // [role_id => [permission_id, ...]]
        $roles = Role::with('permissions:id,slug')->get();
        $superOnlyIds = Permission::where('is_super_admin_only', true)->pluck('id')->all();
        $allValidPermIds = Permission::pluck('id')->all();

        $changes = [];

        DB::transaction(function () use ($roles, $matrix, $superOnlyIds, $allValidPermIds, &$changes) {
            foreach ($roles as $role) {
                // Guardrail: Super Admin always retains ALL permissions (cannot self-lockout)
                if ($role->slug === 'super_admin') {
                    $role->permissions()->sync($allValidPermIds);
                    continue;
                }

                $selected = array_map('intval', $matrix[$role->id] ?? []);
                $selected = array_values(array_intersect($selected, $allValidPermIds));
                // Guardrail: Non-super-admin roles can never receive super-admin-only permissions
                $selected = array_values(array_diff($selected, $superOnlyIds));

                $oldIds = $role->permissions->pluck('id')->all();
                sort($oldIds);
                sort($selected);

                if ($oldIds !== $selected) {
                    $role->permissions()->sync($selected);
                    $changes[$role->slug] = ['before' => $oldIds, 'after' => $selected];
                }
            }
        });

        $this->security->log(
            $request->user()->id, null, 'role_permissions_updated', Role::class, null,
            'Super Admin updated dynamic role permission matrix (' . count($changes) . ' role(s) modified).',
            [], $changes, $request
        );

        return back()->with('success', 'Role permissions updated live and audited.');
    }

    public function updateControls(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lockdown_mode' => ['nullable', 'boolean'],
            'ip_allowlist' => ['nullable', 'string', 'max:500'],
            'password_expiry_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        SystemSetting::updateOrCreate(
            ['key' => 'lockdown_mode'],
            ['value' => $request->boolean('lockdown_mode') ? '1' : '0', 'value_type' => 'bool', 'updated_by' => $request->user()->id]
        );
        SystemSetting::updateOrCreate(
            ['key' => 'ip_allowlist'],
            ['value' => trim((string) ($validated['ip_allowlist'] ?? '')), 'value_type' => 'string', 'updated_by' => $request->user()->id]
        );
        SystemSetting::updateOrCreate(
            ['key' => 'password_expiry_days'],
            ['value' => (string) $validated['password_expiry_days'], 'value_type' => 'int', 'updated_by' => $request->user()->id]
        );

        $this->security->log(
            $request->user()->id, null, 'security_measurements_updated', SystemSetting::class, null,
            'Updated lockdown mode, IP allowlist, and password expiry policy.',
            [], [
                'lockdown_mode' => $request->boolean('lockdown_mode'),
                'ip_allowlist' => trim((string) ($validated['ip_allowlist'] ?? '')),
                'password_expiry_days' => (int) $validated['password_expiry_days'],
            ], $request
        );

        return back()->with('success', 'Security measurements saved and enforced live.');
    }

    public function revokeSession(Request $request, string $sessionId): RedirectResponse
    {
        abort_if($sessionId === $request->session()->getId(), 422, 'Use Logout to end your own active session.');

        DB::table('sessions')->where('id', $sessionId)->delete();

        $this->security->log(
            $request->user()->id, null, 'session_revoked', null, null,
            'Super Admin force-terminated an active session.', [], ['session_id_prefix' => substr($sessionId, 0, 10)], $request
        );

        return back()->with('success', 'Active session force-terminated.');
    }
}
