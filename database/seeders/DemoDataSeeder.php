<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Role;
use App\Models\Sbu;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\TaskUpdate;
use App\Models\User;
use App\Notifications\PortalEventNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * Realistic, non-confidential B2B electronics/defence manufacturing DEMO data ONLY.
     * Contains ZERO real BEL employee details or classified information.
     */
    public function run(): void
    {
        $password = (string) config('bel.demo_password', 'BelDemo@2026');
        $hashed = Hash::make($password);

        // 1. Rename optional SBU-3/4/5 display labels cleanly (remain editable by Super Admin)
        $radar = Sbu::where('code', 'RADAR')->firstOrFail();
        $antenna = Sbu::where('code', 'ANTENNA')->firstOrFail();
        $metro = Sbu::where('code', 'TRAIN_METRO')->firstOrFail();
        Sbu::where('code', 'SBU_3')->update(['name' => 'NCS & C4I', 'description' => 'Network Centric Systems & tactical integration unit (configurable name).']);
        Sbu::where('code', 'SBU_4')->update(['name' => 'Satcom', 'description' => 'Defence satellite communication unit (configurable name).']);
        Sbu::where('code', 'SBU_5')->update(['name' => 'PCB & Testing', 'description' => 'In-house PCB fabrication & environmental testing (configurable name).']);

        // 2. Departments
        $rdrSys = Department::firstOrCreate(['sbu_id' => $radar->id, 'code' => 'RDR-SYS'], ['name' => 'Radar Systems Engineering', 'description' => 'Design, firmware & integration of land-based radar systems.', 'is_active' => true]);
        $rdrQa = Department::firstOrCreate(['sbu_id' => $radar->id, 'code' => 'RDR-QA'], ['name' => 'Radar Quality & ESS', 'description' => 'Environmental stress screening & acceptance tests.', 'is_active' => true]);
        $antRf = Department::firstOrCreate(['sbu_id' => $antenna->id, 'code' => 'ANT-RF'], ['name' => 'RF & Antenna Design', 'description' => 'High-gain parabolic & tracking antenna arrays.', 'is_active' => true]);
        $metCtl = Department::firstOrCreate(['sbu_id' => $metro->id, 'code' => 'MET-CTL'], ['name' => 'Rail Telemetry & Control', 'description' => 'Metro signalling & onboard telemetry units.', 'is_active' => true]);

        // 3. Users (All 5 Roles + Cross-SBU Isolation Account + 1 Pending Approval Sign-Up)
        $roles = Role::pluck('id', 'slug');

        $superAdmin = User::updateOrCreate(['employee_id' => 'BEL-SA-001'], [
            'name' => 'Rajesh Verma',
            'email' => 'superadmin.demo@bel-portal.local',
            'designation' => 'Portal Super Administrator',
            'phone_ext' => '1001',
            'role_id' => $roles['super_admin'],
            'sbu_id' => null,
            'department_id' => null,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $radarAdmin = User::updateOrCreate(['employee_id' => 'BEL-RDR-002'], [
            'name' => 'Anita Sharma',
            'email' => 'sbuadmin.radar@bel-portal.local',
            'designation' => 'SBU Administrator — Radar',
            'phone_ext' => '2102',
            'role_id' => $roles['sbu_admin'],
            'sbu_id' => $radar->id,
            'department_id' => null,
            'manager_id' => $superAdmin->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $antAdmin = User::updateOrCreate(['employee_id' => 'BEL-ANT-002'], [
            'name' => 'Vikram Joshi',
            'email' => 'sbuadmin.antenna@bel-portal.local',
            'designation' => 'SBU Administrator — Antenna',
            'phone_ext' => '3102',
            'role_id' => $roles['sbu_admin'],
            'sbu_id' => $antenna->id,
            'department_id' => null,
            'manager_id' => $superAdmin->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $hodRadar = User::updateOrCreate(['employee_id' => 'BEL-RDR-003'], [
            'name' => 'Suresh Kulkarni',
            'email' => 'hod.radar@bel-portal.local',
            'designation' => 'Head of Department — Radar Systems',
            'phone_ext' => '2110',
            'role_id' => $roles['hod'],
            'sbu_id' => $radar->id,
            'department_id' => $rdrSys->id,
            'manager_id' => $radarAdmin->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $pmRadar = User::updateOrCreate(['employee_id' => 'BEL-RDR-004'], [
            'name' => 'Priya Nair',
            'email' => 'pm.radar@bel-portal.local',
            'designation' => 'Project Manager — Radar Systems',
            'phone_ext' => '2125',
            'role_id' => $roles['project_manager'],
            'sbu_id' => $radar->id,
            'department_id' => $rdrSys->id,
            'manager_id' => $hodRadar->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $empRadar = User::updateOrCreate(['employee_id' => 'BEL-RDR-101'], [
            'name' => 'Amit Patel',
            'email' => 'emp.radar@bel-portal.local',
            'designation' => 'Senior Engineer (DSP)',
            'phone_ext' => '2141',
            'role_id' => $roles['employee'],
            'sbu_id' => $radar->id,
            'department_id' => $rdrSys->id,
            'manager_id' => $pmRadar->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $empRadar2 = User::updateOrCreate(['employee_id' => 'BEL-RDR-102'], [
            'name' => 'Deepak Rao',
            'email' => 'emp2.radar@bel-portal.local',
            'designation' => 'Quality Test Engineer',
            'phone_ext' => '2208',
            'role_id' => $roles['employee'],
            'sbu_id' => $radar->id,
            'department_id' => $rdrQa->id,
            'manager_id' => $pmRadar->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        $empAntenna = User::updateOrCreate(['employee_id' => 'BEL-ANT-102'], [
            'name' => 'Neha Gupta',
            'email' => 'emp.antenna@bel-portal.local',
            'designation' => 'RF Antenna Engineer',
            'phone_ext' => '3144',
            'role_id' => $roles['employee'],
            'sbu_id' => $antenna->id,
            'department_id' => $antRf->id,
            'manager_id' => $antAdmin->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => true,
        ]);

        // Pending self-registration user (ready for Super Admin / SBU Admin to Approve/Activate!)
        User::updateOrCreate(['employee_id' => 'BEL-RDR-109'], [
            'name' => 'Rohit Mehta',
            'email' => 'pending.radar@bel-portal.local',
            'designation' => 'Graduate Engineer Trainee',
            'role_id' => $roles['employee'],
            'sbu_id' => $radar->id,
            'department_id' => $rdrSys->id,
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'is_active' => false,
        ]);

        // 4. Projects (Realistic B2B Electronics / Defence Manufacturing Demo Names)
        $p1 = Project::firstOrCreate(['code' => 'PRJ-RDR-201'], [
            'sbu_id' => $radar->id,
            'department_id' => $rdrSys->id,
            'project_manager_id' => $pmRadar->id,
            'created_by' => $hodRadar->id,
            'name' => 'X-Band Surveillance Radar Sub-Assembly',
            'description' => 'Firmware calibration, DSP signal pipeline integration, and subsystem factory acceptance readiness.',
            'status' => 'active',
            'priority' => 'high',
            'progress_percent' => 62,
            'start_date' => now()->subDays(30)->toDateString(),
            'target_end_date' => now()->addDays(45)->toDateString(),
        ]);
        $p1->members()->syncWithoutDetaching([
            $pmRadar->id => ['member_role' => 'lead', 'added_by' => $hodRadar->id],
            $empRadar->id => ['member_role' => 'contributor', 'added_by' => $pmRadar->id],
            $empRadar2->id => ['member_role' => 'reviewer', 'added_by' => $pmRadar->id],
        ]);

        $p2 = Project::firstOrCreate(['code' => 'PRJ-RDR-204'], [
            'sbu_id' => $radar->id,
            'department_id' => $rdrQa->id,
            'project_manager_id' => $pmRadar->id,
            'created_by' => $radarAdmin->id,
            'name' => 'Environmental Stress Screening (ESS) Jig',
            'description' => 'Temperature cycling, humidity chamber, and vibration screening fixture upgrade for Radar QA line.',
            'status' => 'active',
            'priority' => 'medium',
            'progress_percent' => 35,
            'start_date' => now()->subDays(18)->toDateString(),
            'target_end_date' => now()->addDays(60)->toDateString(),
        ]);
        $p2->members()->syncWithoutDetaching([
            $pmRadar->id => ['member_role' => 'lead', 'added_by' => $radarAdmin->id],
            $empRadar2->id => ['member_role' => 'contributor', 'added_by' => $pmRadar->id],
        ]);

        $p3 = Project::firstOrCreate(['code' => 'PRJ-ANT-301'], [
            'sbu_id' => $antenna->id,
            'department_id' => $antRf->id,
            'project_manager_id' => $antAdmin->id,
            'created_by' => $antAdmin->id,
            'name' => 'Dual-Polarised Earth Station Antenna Array',
            'description' => 'Anechoic chamber gain verification and reflector feed alignment (cross-SBU isolation test project).',
            'status' => 'active',
            'priority' => 'critical',
            'progress_percent' => 48,
            'start_date' => now()->subDays(22)->toDateString(),
            'target_end_date' => now()->addDays(32)->toDateString(),
        ]);
        $p3->members()->syncWithoutDetaching([
            $antAdmin->id => ['member_role' => 'lead', 'added_by' => $antAdmin->id],
            $empAntenna->id => ['member_role' => 'contributor', 'added_by' => $antAdmin->id],
        ]);

        $p4 = Project::firstOrCreate(['code' => 'PRJ-MET-401'], [
            'sbu_id' => $metro->id,
            'department_id' => $metCtl->id,
            'project_manager_id' => $superAdmin->id,
            'created_by' => $superAdmin->id,
            'name' => 'Metro Onboard Telemetry Interface Unit',
            'description' => 'Planning phase for ruggedised rail signalling gateway & diagnostic interface board.',
            'status' => 'planning',
            'priority' => 'medium',
            'progress_percent' => 15,
            'start_date' => now()->subDays(5)->toDateString(),
            'target_end_date' => now()->addDays(90)->toDateString(),
        ]);

        // 5. Milestones
        $m1 = Milestone::firstOrCreate(['project_id' => $p1->id, 'title' => 'RF Front-End Bench Verification'], [
            'created_by' => $pmRadar->id, 'description' => 'Complete noise figure & return-loss checks.', 'due_date' => now()->subDays(5)->toDateString(), 'status' => 'completed',
        ]);
        $m2 = Milestone::firstOrCreate(['project_id' => $p1->id, 'title' => 'DSP Firmware v2.1 Calibration'], [
            'created_by' => $pmRadar->id, 'description' => 'Validate clutter filter coefficients on test bench.', 'due_date' => now()->addDays(6)->toDateString(), 'status' => 'in_progress',
        ]);
        $m3 = Milestone::firstOrCreate(['project_id' => $p2->id, 'title' => 'Thermal Chamber Profile Sign-Off'], [
            'created_by' => $pmRadar->id, 'description' => 'Confirm -40°C to +70°C cycling profile.', 'due_date' => now()->addDays(18)->toDateString(), 'status' => 'in_progress',
        ]);
        $m4 = Milestone::firstOrCreate(['project_id' => $p3->id, 'title' => 'Anechoic Pattern Measurement'], [
            'created_by' => $antAdmin->id, 'description' => 'Azimuth & elevation beamwidth validation.', 'due_date' => now()->addDays(12)->toDateString(), 'status' => 'in_progress',
        ]);
        Milestone::firstOrCreate(['project_id' => $p4->id, 'title' => 'System Requirements Freeze'], [
            'created_by' => $superAdmin->id, 'description' => 'Finalise interface control document.', 'due_date' => now()->addDays(25)->toDateString(), 'status' => 'pending',
        ]);

        // 6. Tasks (includes overdue, due-within-2-days, completed, progress updates, server timer logs)
        $t1 = Task::firstOrCreate(['project_id' => $p1->id, 'title' => 'Calibrate Doppler Clutter Filter Bank'], [
            'milestone_id' => $m2->id, 'assigned_to' => $empRadar->id, 'assigned_by' => $pmRadar->id,
            'description' => 'Run bench verification script and attach summary test report.',
            'priority' => 'high', 'status' => 'in_progress', 'progress_percent' => 65, 'due_date' => now()->addDays(2)->toDateString(),
        ]);
        $t2 = Task::firstOrCreate(['project_id' => $p1->id, 'title' => 'Review Interface Control Document (ICD)'], [
            'milestone_id' => $m2->id, 'assigned_to' => $empRadar->id, 'assigned_by' => $pmRadar->id,
            'description' => 'Cross-check connector pinouts and grounding notes.',
            'priority' => 'critical', 'status' => 'in_progress', 'progress_percent' => 40, 'due_date' => now()->subDays(2)->toDateString(), // Overdue!
        ]);
        $t3 = Task::firstOrCreate(['project_id' => $p1->id, 'title' => 'RF Front-End Insertion Loss Sheet'], [
            'milestone_id' => $m1->id, 'assigned_to' => $empRadar->id, 'assigned_by' => $pmRadar->id,
            'description' => 'Compile insertion loss table across operating band.',
            'priority' => 'medium', 'status' => 'completed', 'progress_percent' => 100, 'due_date' => now()->subDays(6)->toDateString(),
        ]);
        $t4 = Task::firstOrCreate(['project_id' => $p2->id, 'title' => 'Prepare Vibration Test Fixture Checklist'], [
            'milestone_id' => $m3->id, 'assigned_to' => $empRadar2->id, 'assigned_by' => $pmRadar->id,
            'description' => 'Verify torque specs and accelerometer mounting points.',
            'priority' => 'medium', 'status' => 'in_progress', 'progress_percent' => 50, 'due_date' => now()->addDays(1)->toDateString(), // Due soon!
        ]);
        $t5 = Task::firstOrCreate(['project_id' => $p3->id, 'title' => 'Measure Cross-Polarisation Isolation'], [
            'milestone_id' => $m4->id, 'assigned_to' => $empAntenna->id, 'assigned_by' => $antAdmin->id,
            'description' => 'Record azimuth sweep results inside anechoic chamber.',
            'priority' => 'high', 'status' => 'in_progress', 'progress_percent' => 55, 'due_date' => now()->addDays(8)->toDateString(),
        ]);

        // Task Updates & Server-Recorded Time Logs
        if (TaskUpdate::where('task_id', $t1->id)->count() === 0) {
            TaskUpdate::create([
                'task_id' => $t1->id, 'user_id' => $empRadar->id, 'update_type' => 'progress_change',
                'old_value' => '0%', 'new_value' => '65%', 'comment' => 'Completed sub-band 1 & 2 sweeps; final verification scheduled.',
            ]);
        }
        if (TaskTimeLog::where('task_id', $t1->id)->count() === 0) {
            TaskTimeLog::create([
                'task_id' => $t1->id, 'user_id' => $empRadar->id,
                'started_at' => now()->subHours(5), 'stopped_at' => now()->subHours(3)->subMinutes(15),
                'duration_seconds' => 6300, 'note' => 'Bench calibration run (server-recorded).',
            ]);
        }
        if (TaskTimeLog::where('task_id', $t3->id)->count() === 0) {
            TaskTimeLog::create([
                'task_id' => $t3->id, 'user_id' => $empRadar->id,
                'started_at' => now()->subDays(7)->setTime(10, 0), 'stopped_at' => now()->subDays(7)->setTime(12, 30),
                'duration_seconds' => 9000, 'note' => 'Finalised insertion loss spreadsheet.',
            ]);
        }

        // 7. Internal Intranet Mail (zero SMTP)
        if (Message::where('subject', 'Radar Bench Review — Friday Schedule')->doesntExist()) {
            $msg1 = Message::create([
                'sender_id' => $pmRadar->id, 'thread_key' => (string) Str::uuid(),
                'subject' => 'Radar Bench Review — Friday Schedule',
                'body' => "Team,\n\nPlease upload updated calibration observations under PRJ-RDR-201 before Friday 11:00 AM so we can lock Milestone M2.\n\nRegards,\nPriya Nair\nProject Manager — Radar Systems",
                'sent_at' => now()->subHours(4),
            ]);
            MessageRecipient::create(['message_id' => $msg1->id, 'recipient_id' => $empRadar->id, 'recipient_type' => 'to', 'folder' => 'inbox', 'is_read' => false, 'is_starred' => true]);
            MessageRecipient::create(['message_id' => $msg1->id, 'recipient_id' => $hodRadar->id, 'recipient_type' => 'cc', 'folder' => 'inbox', 'is_read' => true, 'read_at' => now()->subHours(2)]);

            $msg2 = Message::create([
                'sender_id' => $superAdmin->id, 'thread_key' => (string) Str::uuid(),
                'subject' => 'Intranet Security Compliance Reminder',
                'body' => "All SBU Administrators,\n\nPlease review pending account registration requests inside Organisation Management and verify SBU boundary assignments before approving access.\n\n— Super Administrator",
                'sent_at' => now()->subDay(),
            ]);
            MessageRecipient::create(['message_id' => $msg2->id, 'recipient_id' => $radarAdmin->id, 'recipient_type' => 'to', 'folder' => 'inbox', 'is_read' => false]);
            MessageRecipient::create(['message_id' => $msg2->id, 'recipient_id' => $antAdmin->id, 'recipient_type' => 'to', 'folder' => 'inbox', 'is_read' => true, 'read_at' => now()->subHours(18)]);
        }

        // 8. Notifications (relative URLs only!)
        if ($empRadar->notifications()->count() === 0) {
            $empRadar->notify(new PortalEventNotification(
                'task_due_soon',
                'Task Due Soon',
                'Calibrate Doppler Clutter Filter Bank is due in 2 days.',
                '/tasks/' . $t1->id
            ));
            $empRadar->notify(new PortalEventNotification(
                'task_status_changed',
                'Task Overdue Alert',
                'Review Interface Control Document (ICD) passed its target due date.',
                '/tasks/' . $t2->id
            ));
        }
        if ($superAdmin->notifications()->count() === 0) {
            $superAdmin->notify(new PortalEventNotification(
                'account_pending',
                'Pending Sign-Up Approval',
                'Rohit Mehta (BEL-RDR-109) requested Radar SBU employee access.',
                '/organisation'
            ));
        }

        // 9. Initial Audit Trail Entry
        if (AuditLog::where('event_type', 'demo_seed_initialized')->doesntExist()) {
            AuditLog::create([
                'actor_id' => $superAdmin->id,
                'sbu_id' => null,
                'event_type' => 'demo_seed_initialized',
                'auditable_type' => User::class,
                'auditable_id' => $superAdmin->id,
                'description' => 'Non-confidential B2B demo workspace seeded for Ghaziabad Unit portal walkthrough.',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'CLI Seeder',
                'created_at' => now(),
            ]);
        }
    }
}
