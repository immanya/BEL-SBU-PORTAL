<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Role;
use App\Models\Sbu;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SbuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AllRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_authenticated_pages_render_without_500(): void
    {
        $this->seed([RoleSeeder::class, PermissionSeeder::class, SbuSeeder::class]);

        $superRole = Role::where('slug', 'super_admin')->firstOrFail();
        $empRole = Role::where('slug', 'employee')->firstOrFail();
        $radar = Sbu::where('code', 'RADAR')->firstOrFail();
        $dept = Department::create(['sbu_id' => $radar->id, 'code' => 'RDR-ENG', 'name' => 'Radar Engineering']);

        $admin = User::create([
            'employee_id' => 'ADM-001',
            'name' => 'Smoke Admin',
            'role_id' => $superRole->id,
            'sbu_id' => null,
            'password' => Hash::make('StrongPass@2026'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $emp = User::create([
            'employee_id' => 'EMP-001',
            'name' => 'Smoke Emp',
            'role_id' => $empRole->id,
            'sbu_id' => $radar->id,
            'department_id' => $dept->id,
            'password' => Hash::make('StrongPass@2026'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $project = Project::create([
            'sbu_id' => $radar->id,
            'department_id' => $dept->id,
            'created_by' => $admin->id,
            'manager_id' => $admin->id,
            'code' => 'PRJ-001',
            'name' => 'Radar Smoke Project',
            'status' => 'active',
            'priority' => 'high',
        ]);
        $milestone = Milestone::create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'title' => 'Phase 1',
            'due_date' => now()->addDays(10),
            'status' => 'in_progress',
        ]);
        $task = Task::create([
            'project_id' => $project->id,
            'milestone_id' => $milestone->id,
            'assigned_to' => $emp->id,
            'assigned_by' => $admin->id,
            'title' => 'Smoke Task',
            'priority' => 'high',
            'status' => 'in_progress',
            'due_date' => now()->addDays(5),
        ]);
        $msg = Message::create([
            'sender_id' => $admin->id,
            'thread_key' => 'thread-smoke-001',
            'subject' => 'Welcome',
            'body' => 'Internal mail smoke test.',
            'sent_at' => now(),
        ]);
        MessageRecipient::create([
            'message_id' => $msg->id,
            'recipient_id' => $emp->id,
            'recipient_type' => 'to',
            'folder' => 'inbox',
            'is_read' => false,
        ]);

        $adminPages = [
            '/dashboard',
            '/organisation',
            '/projects',
            "/projects/{$project->id}",
            '/milestones',
            '/tasks',
            "/tasks/{$task->id}",
            '/mail',
            '/mail/unread-count',
            '/notifications',
            '/notifications/poll',
            '/reports',
            '/audit-logs',
            '/api/audit-logs',
            '/settings',
            '/settings/permissions',
            '/api/security-settings',
            '/design-system',
            '/health',
        ];

        foreach ($adminPages as $url) {
            $resp = $this->actingAs($admin)->withSession(['bel_last_activity' => time()])->get($url);
            $this->assertSame(200, $resp->getStatusCode(), "Admin GET {$url} failed with {$resp->getStatusCode()}");
        }

        $empPages = [
            '/dashboard',
            '/projects',
            '/milestones',
            '/tasks',
            "/tasks/{$task->id}",
            '/mail',
            "/mail/{$msg->id}",
            '/notifications',
            '/reports',
        ];
        foreach ($empPages as $url) {
            $resp = $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->get($url);
            $this->assertSame(200, $resp->getStatusCode(), "Employee GET {$url} failed with {$resp->getStatusCode()}");
        }
    }
}
