<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CsvImportExportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class CompleteV2FlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['bel.demo_mode' => true, 'bel.demo_password' => 'BelDemo@2026']);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_and_demo_login_and_profile_work(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Bharat Electronics Limited')
            ->assertSee('Site IV, Sahibabad Industrial Area')
            ->assertSee('Radar');

        $this->get('/login')->assertOk()->assertSee('BEL-SA-001');

        // Super Admin login redirects to /dashboard
        $this->post('/login', [
            'employee_id' => 'BEL-SA-001',
            'password' => 'BelDemo@2026',
        ])->assertRedirect('/dashboard');

        $admin = User::where('employee_id', 'BEL-SA-001')->firstOrFail();

        // Render every major page including /profile
        $radarProject = Project::where('code', 'PRJ-RDR-201')->firstOrFail();
        $task = Task::where('project_id', $radarProject->id)->firstOrFail();

        foreach ([
            '/dashboard', '/profile', '/organisation', '/projects',
            "/projects/{$radarProject->id}", '/milestones', '/tasks',
            "/tasks/{$task->id}", '/mail', '/notifications', '/reports',
            '/audit-logs', '/settings', '/settings/permissions', '/health',
        ] as $url) {
            $this->actingAs($admin)
                ->withSession(['bel_last_activity' => time()])
                ->get($url)
                ->assertOk();
        }

        // Update profile
        $this->actingAs($admin)
            ->withSession(['bel_last_activity' => time()])
            ->put('/profile', [
                'name' => 'Rajesh Verma Updated',
                'email' => 'superadmin.demo@bel-portal.local',
                'designation' => 'Chief Portal Admin',
                'phone_ext' => '1009',
            ])->assertRedirect();

        $this->assertSame('Rajesh Verma Updated', $admin->fresh()->name);
    }

    public function test_offline_forgot_and_reset_password_token_flow(): void
    {
        // Request reset for demo employee
        $resp = $this->post('/forgot-password', [
            'employee_id' => 'BEL-RDR-101',
            'reason' => 'Testing reset flow',
        ]);
        $resp->assertRedirect('/forgot-password');
        $demoUrl = session('demo_reset_url');
        $this->assertNotEmpty($demoUrl);

        parse_str(parse_url($demoUrl, PHP_URL_QUERY) ?? '', $query);
        $pathParts = explode('/', trim(parse_url($demoUrl, PHP_URL_PATH) ?? '', '/'));
        $token = end($pathParts);

        $this->get($demoUrl)->assertOk()->assertSee('Reset Password');

        // Reset with new strong password
        $this->post('/reset-password', [
            'token' => $token,
            'employee_id' => $query['employee_id'],
            'password' => 'NewStrong@2026',
            'password_confirmation' => 'NewStrong@2026',
        ])->assertRedirect('/login');

        // Token must be deleted after use
        $this->assertDatabaseMissing('password_reset_tokens', ['employee_id' => 'BEL-RDR-101']);

        // Sign in succeeds with new password
        $this->post('/login', [
            'employee_id' => 'BEL-RDR-101',
            'password' => 'NewStrong@2026',
        ])->assertRedirect('/dashboard');
    }

    public function test_security_lockout_idor_polling_timer_audit_csv(): void
    {
        // 1. 5 failed logins lock account for 15 minutes
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['employee_id' => 'BEL-RDR-101', 'password' => 'WrongPass!']);
        }
        $emp = User::where('employee_id', 'BEL-RDR-101')->firstOrFail();
        $this->assertTrue($emp->isLocked());
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'account_locked', 'actor_id' => $emp->id]);

        // Unlock for remaining checks
        $emp->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();

        // 2. Cross-SBU IDOR blocked (Radar Admin cannot view Antenna project)
        $radarAdmin = User::where('employee_id', 'BEL-RDR-002')->firstOrFail();
        $antennaProj = Project::where('code', 'PRJ-ANT-301')->firstOrFail();
        $this->actingAs($radarAdmin)->withSession(['bel_last_activity' => time()])
            ->get("/projects/{$antennaProj->id}")->assertForbidden();

        // 3. Employee restrictions enforced server-side (sees ONLY own work)
        $task = Task::where('assigned_to', $emp->id)->firstOrFail();
        $colleague = User::where('employee_id', 'BEL-RDR-102')->firstOrFail();
        $colleagueTask = Task::where('assigned_to', $colleague->id)->firstOrFail();
        $radarProject = Project::where('code', 'PRJ-RDR-201')->firstOrFail();
        $empOtherProject = Project::where('code', 'PRJ-RDR-204')->firstOrFail();

        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->delete("/tasks/{$task->id}")->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->patch("/tasks/{$task->id}/due-date", ['due_date' => now()->addDays(15)->toDateString()])->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get("/tasks/{$colleagueTask->id}")->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get("/projects/{$empOtherProject->id}")->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get("/projects/{$radarProject->id}")->assertOk()->assertDontSee($colleague->name);
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/reports')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/reports/export/projects')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/reports/export/tasks')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/reports/export/workload')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/organisation')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/settings')->assertForbidden();
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->get('/audit-logs')->assertForbidden();
        // Employee cannot send mail to another SBU or peer employee
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->post('/mail', [
                'action' => 'send',
                'to_ids' => [$colleague->id],
                'subject' => 'Peer test',
                'body' => 'Should be blocked',
            ])->assertForbidden();

        // 4. Polling does NOT extend 30-min idle timeout
        $stale = time() - 1200;
        $this->actingAs($emp)->withSession(['bel_last_activity' => $stale])
            ->withHeader('X-BEL-Background-Poll', '1')
            ->getJson('/notifications/poll')->assertOk();
        $this->assertEquals($stale, session('bel_last_activity'));
        $this->actingAs($emp)->withSession(['bel_last_activity' => time() - 2000])
            ->withHeader('X-BEL-Background-Poll', '1')
            ->getJson('/notifications/poll')->assertStatus(401);

        // 5. Server timer ignores spoofed duration
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->post("/tasks/{$task->id}/timer/start")->assertRedirect();
        $log = $task->timeLogs()->whereNull('stopped_at')->firstOrFail();
        sleep(1);
        $this->actingAs($emp)->withSession(['bel_last_activity' => time()])
            ->post("/tasks/{$task->id}/timer/{$log->id}/stop", ['duration_seconds' => 999999])->assertRedirect();
        $this->assertLessThan(60, $log->fresh()->duration_seconds);

        // 6. Pending registration cannot sign in before admin approval (must be guest)
        auth()->logout();
        $this->post('/register', [
            'employee_id' => 'BEL-NEW-555',
            'name' => 'Test Applicant',
            'sbu_id' => $antennaProj->sbu_id,
            'role_slug' => 'super_admin',
            'is_active' => 1,
            'password' => 'StrongPass@2026',
            'password_confirmation' => 'StrongPass@2026',
        ])->assertRedirect('/login');
        $newUser = User::with('role')->where('employee_id', 'BEL-NEW-555')->firstOrFail();
        $this->assertSame('employee', $newUser->role->slug);
        $this->assertFalse($newUser->is_active);

        // 7. CSV neutralization
        $csv = new CsvImportExportService();
        $this->assertSame("'=SUM(A1:A5)", $csv->sanitizeCell('=SUM(A1:A5)'));

        // 8. Immutable audit logs
        $audit = AuditLog::firstOrFail();
        $this->expectException(LogicException::class);
        $audit->delete();
    }
}
