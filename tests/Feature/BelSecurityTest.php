<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Project;
use App\Models\Role;
use App\Models\Sbu;
use App\Models\Task;
use App\Models\User;
use App\Services\CsvImportExportService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SbuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class BelSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, SbuSeeder::class]);
    }

    public function test_landing_page_loads_without_auth(): void
    {
        $this->get('/')->assertOk()->assertSee('Radar')->assertSee('Antenna');
    }

    public function test_five_failed_logins_lock_account(): void
    {
        $role = Role::where('slug', 'employee')->firstOrFail();
        $sbu = Sbu::where('code', 'RADAR')->firstOrFail();
        $user = User::create([
            'employee_id' => 'BEL-TEST-001',
            'name' => 'Test Employee',
            'role_id' => $role->id,
            'sbu_id' => $sbu->id,
            'password' => Hash::make('StrongPass@123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['employee_id' => 'BEL-TEST-001', 'password' => 'WrongPass!']);
        }

        $user->refresh();
        $this->assertTrue($user->isLocked());
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'account_locked', 'actor_id' => $user->id]);
    }

    public function test_background_polling_does_not_extend_idle_timeout(): void
    {
        $role = Role::where('slug', 'employee')->firstOrFail();
        $sbu = Sbu::where('code', 'RADAR')->firstOrFail();
        $user = User::create([
            'employee_id' => 'BEL-POLL-001',
            'name' => 'Poll Tester',
            'role_id' => $role->id,
            'sbu_id' => $sbu->id,
            'password' => Hash::make('StrongPass@123'),
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $staleTime = time() - 1200; // 20 min ago (still valid)
        $this->actingAs($user)
            ->withSession(['bel_last_activity' => $staleTime])
            ->withHeader('X-BEL-Background-Poll', '1')
            ->getJson('/notifications/poll')
            ->assertOk();

        // Must NOT have refreshed bel_last_activity
        $this->assertEquals($staleTime, session('bel_last_activity'));

        // Expired session must return 401 JSON on polling request
        $this->actingAs($user)
            ->withSession(['bel_last_activity' => time() - 2000]) // > 30 min
            ->withHeader('X-BEL-Background-Poll', '1')
            ->getJson('/notifications/poll')
            ->assertStatus(401);
    }

    public function test_cross_sbu_idor_and_employee_restrictions(): void
    {
        $sbuAdminRole = Role::where('slug', 'sbu_admin')->firstOrFail();
        $empRole = Role::where('slug', 'employee')->firstOrFail();
        $radar = Sbu::where('code', 'RADAR')->firstOrFail();
        $antenna = Sbu::where('code', 'ANTENNA')->firstOrFail();
        $antDept = Department::create(['sbu_id' => $antenna->id, 'code' => 'ANT-1', 'name' => 'Antenna Dept']);

        $radarAdmin = User::create(['employee_id' => 'BEL-R-ADM', 'name' => 'Radar Admin', 'role_id' => $sbuAdminRole->id, 'sbu_id' => $radar->id, 'password' => Hash::make('StrongPass@123'), 'must_change_password' => false]);
        $emp = User::create(['employee_id' => 'BEL-EMP-1', 'name' => 'Emp 1', 'role_id' => $empRole->id, 'sbu_id' => $antenna->id, 'department_id' => $antDept->id, 'password' => Hash::make('StrongPass@123'), 'must_change_password' => false]);

        $antProject = Project::create(['sbu_id' => $antenna->id, 'department_id' => $antDept->id, 'created_by' => $radarAdmin->id, 'code' => 'PRJ-ANT-99', 'name' => 'Antenna Secret', 'status' => 'active', 'priority' => 'high']);
        $task = Task::create(['project_id' => $antProject->id, 'assigned_to' => $emp->id, 'assigned_by' => $radarAdmin->id, 'title' => 'Test Task', 'priority' => 'high', 'status' => 'pending', 'due_date' => now()->addDays(5)]);

        $this->actingAs($radarAdmin)->withSession(['bel_last_activity' => time()])->get("/projects/{$antProject->id}")->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->delete("/tasks/{$task->id}")->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->patch("/tasks/{$task->id}/due-date", ['due_date' => now()->addDays(10)->toDateString()])->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->get('/audit-logs')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->get('/settings')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->get('/reports/export/workload')->assertForbidden();
    }

    public function test_server_recorded_task_timer_ignores_client_duration(): void
    {
        $empRole = Role::where('slug', 'employee')->firstOrFail();
        $radar = Sbu::where('code', 'RADAR')->firstOrFail();
        $dept = Department::create(['sbu_id' => $radar->id, 'code' => 'RDR-1', 'name' => 'Radar Dept']);
        $emp = User::create(['employee_id' => 'BEL-TMR-1', 'name' => 'Timer Emp', 'role_id' => $empRole->id, 'sbu_id' => $radar->id, 'department_id' => $dept->id, 'password' => Hash::make('StrongPass@123'), 'must_change_password' => false]);
        $project = Project::create(['sbu_id' => $radar->id, 'department_id' => $dept->id, 'created_by' => $emp->id, 'code' => 'PRJ-TMR-1', 'name' => 'Timer Proj', 'status' => 'active', 'priority' => 'medium']);
        $task = Task::create(['project_id' => $project->id, 'assigned_to' => $emp->id, 'assigned_by' => $emp->id, 'title' => 'Timed Task', 'priority' => 'medium', 'status' => 'in_progress', 'due_date' => now()->addDays(3)]);

        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])->post("/tasks/{$task->id}/timer/start")->assertRedirect();
        $log = $task->timeLogs()->firstOrFail();

        sleep(1);
        // Attempt spoofing duration_seconds=999999
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->post("/tasks/{$task->id}/timer/{$log->id}/stop", ['duration_seconds' => 999999])
            ->assertRedirect();

        $log->refresh();
        $this->assertNotNull($log->stopped_at);
        $this->assertLessThan(60, $log->duration_seconds);
    }

    public function test_audit_logs_are_immutable(): void
    {
        $log = AuditLog::create(['event_type' => 'test_event', 'description' => 'Immutable test', 'created_at' => now()]);
        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_csv_formula_neutralization(): void
    {
        $csv = new CsvImportExportService();
        $this->assertSame("'=SUM(A1:A5)", $csv->sanitizeCell('=SUM(A1:A5)'));
        $this->assertSame("'+cmd", $csv->sanitizeCell('+cmd'));
        $this->assertSame("'-1", $csv->sanitizeCell('-1'));
        $this->assertSame("'@import", $csv->sanitizeCell('@import'));
    }

    public function test_self_registration_creates_inactive_employee_pending_approval(): void
    {
        $radar = Sbu::where('code', 'RADAR')->firstOrFail();

        $this->get('/register')->assertOk()->assertSee('Request an account');

        // Attempt privilege escalation by sending role_slug=super_admin and is_active=1
        $this->post('/register', [
            'employee_id' => 'bel-new-77',
            'name' => 'New Engineer',
            'email' => 'new77@bel.local',
            'designation' => 'Engineer',
            'sbu_id' => $radar->id,
            'role_slug' => 'super_admin',
            'is_active' => 1,
            'password' => 'StrongPass@2026',
            'password_confirmation' => 'StrongPass@2026',
        ])->assertRedirect('/login');

        $user = User::with('role')->where('employee_id', 'BEL-NEW-77')->firstOrFail();
        $this->assertSame('employee', $user->role->slug);
        $this->assertFalse($user->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'account_registration_requested',
            'actor_id' => $user->id,
        ]);

        // Must NOT be able to sign in before admin activation
        $this->post('/login', [
            'employee_id' => 'BEL-NEW-77',
            'password' => 'StrongPass@2026',
        ])->assertSessionHasErrors('employee_id');
        $this->assertGuest();
    }
}
