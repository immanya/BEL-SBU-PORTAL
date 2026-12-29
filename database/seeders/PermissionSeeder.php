<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $defs = [
            // Organisation
            ['slug' => 'sbu.rename', 'name' => 'Rename Configurable SBUs', 'group' => 'Organisation', 'super_only' => true, 'roles' => ['super_admin']],
            ['slug' => 'departments.manage', 'name' => 'Create / Toggle Departments', 'group' => 'Organisation', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin']],
            ['slug' => 'employees.manage', 'name' => 'Create / Edit / Deactivate Employees', 'group' => 'Organisation', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin']],
            ['slug' => 'employees.import_csv', 'name' => 'Bulk CSV Employee Import', 'group' => 'Organisation', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin']],

            // Projects & Milestones
            ['slug' => 'projects.create', 'name' => 'Create Projects', 'group' => 'Projects', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod']],
            ['slug' => 'projects.delete', 'name' => 'Archive / Delete Projects', 'group' => 'Projects', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin']],
            ['slug' => 'projects.manage_members', 'name' => 'Manage Project Members', 'group' => 'Projects', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],
            ['slug' => 'milestones.manage', 'name' => 'Create / Complete Milestones', 'group' => 'Projects', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],

            // Tasks & Timer
            ['slug' => 'tasks.create', 'name' => 'Create & Assign Tasks', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],
            ['slug' => 'tasks.reassign', 'name' => 'Reassign Tasks', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],
            ['slug' => 'tasks.change_due_date', 'name' => 'Change Task Due Dates', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],
            ['slug' => 'tasks.delete', 'name' => 'Archive / Delete Tasks', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],
            ['slug' => 'tasks.update_own', 'name' => 'Update Own Task Progress & Comment', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager', 'employee']],
            ['slug' => 'tasks.timer', 'name' => 'Use Server-Recorded Task Timer', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager', 'employee']],
            ['slug' => 'attachments.upload', 'name' => 'Upload Private Vault Attachments', 'group' => 'Tasks', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager', 'employee']],

            // Communication & Reports
            ['slug' => 'mail.use', 'name' => 'Use Internal Intranet Mail', 'group' => 'Communication', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager', 'employee']],
            ['slug' => 'reports.export_csv', 'name' => 'Export CSV Reports', 'group' => 'Reports', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin', 'hod', 'project_manager']],

            // Security & Admin (hard guardrails)
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'group' => 'Security', 'super_only' => false, 'roles' => ['super_admin', 'sbu_admin']],
            ['slug' => 'settings.manage', 'name' => 'Manage Security Settings & Sessions', 'group' => 'Security', 'super_only' => true, 'roles' => ['super_admin']],
            ['slug' => 'permissions.manage', 'name' => 'Manage Dynamic Role Permissions', 'group' => 'Security', 'super_only' => true, 'roles' => ['super_admin']],
        ];

        $rolesBySlug = Role::all()->keyBy('slug');

        foreach ($defs as $def) {
            $perm = Permission::updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'group' => $def['group'],
                    'is_super_admin_only' => $def['super_only'],
                ]
            );

            foreach ($def['roles'] as $slug) {
                if (isset($rolesBySlug[$slug])) {
                    $rolesBySlug[$slug]->permissions()->syncWithoutDetaching([$perm->id]);
                }
            }
        }
    }
}
