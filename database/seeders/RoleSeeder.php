<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'super_admin', 'name' => 'Super Admin', 'description' => 'System-wide configuration, SBUs, SBU Admins, and full audit visibility.', 'hierarchy_level' => 5],
            ['slug' => 'sbu_admin', 'name' => 'SBU Admin', 'description' => 'Manages departments, employees, CSV imports, hierarchy, and projects within assigned SBU.', 'hierarchy_level' => 4],
            ['slug' => 'hod', 'name' => 'Head of Department', 'description' => 'Manages department employees, projects, and Project Manager assignments.', 'hierarchy_level' => 3],
            ['slug' => 'project_manager', 'name' => 'Project Manager', 'description' => 'Manages assigned projects, team members, milestones, tasks, and reviews.', 'hierarchy_level' => 2],
            ['slug' => 'employee', 'name' => 'Employee', 'description' => 'Updates own assigned tasks, comments, attachments, history, and internal mail.', 'hierarchy_level' => 1],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
