# BEL SBU Project Management Portal — Complete File-by-File & Code Guide

**Project Root:** [C:\laragon\www\bel-sbu-portal](file:///C:/laragon/www/bel-sbu-portal)  
**Git Branches:** `main` (baseline commit `92af8e1`, 203 tracked files) → **`feature/offline-intranet-v1`** *(active branch)*  
**Secrets Audit:** `.env` = **0 tracked**, root `vendor/` = **0 tracked**, `public/vendor/` = **10 tracked offline assets**

---

## 1. Request Lifecycle (How Every Click Moves Through the Code)

```mermaid
flowchart LR
    A["Browser Request"] --> B["public/index.php"]
    B --> C["bootstrap/app.php"]
    C --> D["EnforceSecurityMeasurements"]
    D --> E["routes/web.php"]
    E --> F["auth / account.active / session.timeout / password.changed / role"]
    F --> G["Controller + FormRequest"]
    G --> H["Policy + Service"]
    H --> I["Eloquent Model + MySQL 8.4"]
    I --> J["Blade View + Local Assets"]
```

---

## 2. Core Configuration & Routing

| File | Purpose |
|---|---|
| `public/index.php` | Single web entrypoint (Apache `DocumentRoot` points strictly to `public/`). |
| `bootstrap/app.php` | Registers global web middleware `EnforceSecurityMeasurements` and aliases `role`, `account.active`, `session.timeout`, `password.changed`. |
| `bootstrap/providers.php` | Registers `AppServiceProvider`. |
| `app/Providers/AppServiceProvider.php` | Safely loads dynamic `system_settings` values from MySQL into `config('bel.*')` at boot. |
| `config/bel.php` | Central portal config: identity, PHP/Laravel minimums (`8.3.0` / `13`), 6 default SBUs, `lockout_minutes: 15`, `session_timeout_minutes: 30`, polling exclusions (`notifications/poll`, `mail/unread-count`), `task_time_logs` rules, upload extensions/size, and vendor asset manifest. |
| `config/app.php`, `auth.php`, `cache.php`, `database.php`, `filesystems.php`, `logging.php`, `mail.php`, `queue.php`, `services.php`, `session.php` | Standard Laravel 13 configuration files (offline drivers via `.env`: `mysql`, `database`, `local`, `log`). |
| `routes/web.php` | All 67 web/API routes grouped by guest vs protected vs role (`super_admin`, `sbu_admin`). |
| `routes/console.php` | CLI/scheduled route definitions. |

---

## 3. Database Layer (20 Migrations + 4 Seeders)

### Migrations (`database/migrations/`)
| File | Table(s) & Role |
|---|---|
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` — offline DB cache driver. |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` — Laravel queue tables. |
| `2026_01_01_000001_create_roles_table.php` | `roles` — 5 RBAC roles with `slug` & `hierarchy_level`. |
| `2026_01_01_000002_create_sbus_table.php` | `sbus` — 6 Strategic Business Units (`is_name_editable` flag for SBU-3/4/5). |
| `2026_01_01_000003_create_departments_table.php` | `departments` — departments scoped to `sbu_id`. |
| `2026_01_01_000004_create_users_table.php` | `users` — `employee_id`, `role_id`, `sbu_id`, `department_id`, `manager_id`, `failed_login_attempts`, `locked_until`, `must_change_password`, `password_changed_at`, `last_login_at`, `last_activity_at`, `is_active`, soft deletes. |
| `2026_01_01_000005_create_password_reset_requests_table.php` | Offline admin-handled password reset requests (zero email/SMTP). |
| `2026_01_01_000006_create_audit_logs_table.php` | Immutable actor/SBU/event/diff/IP/timestamp log table. |
| `2026_01_01_000007_create_sessions_table.php` | Database-backed user sessions (enables Active Sessions listing & Force Logout). |
| `2026_01_01_000008_create_projects_table.php` | Projects scoped by `sbu_id`, `department_id`, manager, status, priority, dates, progress. |
| `2026_01_01_000009_create_project_members_table.php` | Pivot linking projects to permitted users (`member_role`, `added_by`, `joined_at`). |
| `2026_01_01_000010_create_milestones_table.php` | Project milestones with `created_by`, `due_date`, `status`. |
| `2026_01_01_000011_create_tasks_table.php` | Tasks linked to project, optional milestone, assignee, creator, priority, status, progress, due date. |
| `2026_01_01_000012_create_task_updates_table.php` | Task progress history / comments log. |
| `2026_01_01_000013_create_messages_table.php` | Internal intranet mail messages (`sender_id`, `thread_key`, `subject`, `body`, `sent_at`). |
| `2026_01_01_000014_create_message_recipients_table.php` | Per-recipient mail state (`to`/`cc`, `folder`, `is_read`, `is_starred`). |
| `2026_01_01_000015_create_attachments_table.php` | Metadata & SHA-256 checksums for private vault files stored outside `public/`. |
| `2026_01_01_000016_create_notifications_and_settings_tables.php` | `notifications` (Laravel DB notifications) + `system_settings` (dynamic security controls). |
| `2026_01_01_000017_create_task_time_logs_table.php` | Server-recorded task timer sessions (`started_at`, `stopped_at`, `duration_seconds`, `note`). |
| `2026_01_01_000018_create_permissions_tables.php` | `permissions` & `permission_role` for Super Admin dynamic permission matrix. |

### Seeders (`database/seeders/`)
| File | Purpose |
|---|---|
| `DatabaseSeeder.php` | Production-clean orchestrator: runs `RoleSeeder`, `PermissionSeeder`, `SbuSeeder` (zero demo users/passwords). |
| `RoleSeeder.php` | Seeds the 5 roles (`super_admin`, `sbu_admin`, `hod`, `project_manager`, `employee`). |
| `PermissionSeeder.php` | Seeds 20 toggleable permissions and default role assignments. |
| `SbuSeeder.php` | Seeds `Radar`, `Antenna`, `Train & Metro`, `SBU-3`, `SBU-4`, `SBU-5`. |

---

## 4. Models (`app/Models/` — 16 Files)

| File | Key Responsibilities |
|---|---|
| `Role.php` | Role metadata + `permissions()` many-to-many. |
| `Sbu.php` | SBU metadata + `departments()`, `users()`, `projects()`. |
| `Department.php` | Belongs to `Sbu`, has many `users` & `projects`. |
| `User.php` | Authenticatable model with `$attributes` defaults (`is_active => true`, `must_change_password => true`, `failed_login_attempts => 0`), `hasRole()`, `hasPermission()`, `isLocked()`, `role()`, `sbu()`, `department()`, `manager()`, `tasks()`, `SoftDeletes`. |
| `Project.php` | SBU/department-scoped project with `members()`, `milestones()`, `tasks()`. |
| `Milestone.php` | Project milestone linked to `project()` and `tasks()`. |
| `Task.php` | Task with `project()`, `milestone()`, `assignee()`, `updates()`, `attachments()`, `timeLogs()`, `totalLoggedSeconds()`. |
| `TaskUpdate.php` | Immutable-style progress/comment history entry. |
| `TaskTimeLog.php` | Timer record with `isRunning()` helper. |
| `Message.php` | Internal mail body, `sender()`, `recipients()`, `attachments()`. |
| `MessageRecipient.php` | Recipient folder (`inbox`, `sent`, `drafts`, `starred`, `trash`), read/star flags. |
| `Attachment.php` | Polymorphic private file record + SHA-256 hash. |
| `AuditLog.php` | Throws `\LogicException` on `updating` and `deleting` so records cannot be modified via Eloquent. |
| `PasswordResetRequest.php` | Tracks offline admin-reviewed reset requests. |
| `Permission.php` | Dynamic permission key/label for Admin matrix. |
| `SystemSetting.php` | Key-value security settings table with `getValue()` / `setValue()`. |

---

## 5. Middleware (`app/Http/Middleware/` — 5 Files)

| File | What It Enforces |
|---|---|
| `EnforceSecurityMeasurements.php` | Global web middleware: IP allowlist (localhost always allowed), Emergency Lockdown (`503` except Super Admin/login/health), password expiry redirect, and hardened headers (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`). |
| `EnsureAccountActive.php` | Logs out & invalidates session if user becomes inactive or locked mid-session. |
| `CheckSessionTimeout.php` | Enforces 30-min inactivity timeout. **Skips refreshing `bel_last_activity`** on polling (`X-BEL-Background-Poll: 1` or excluded routes) and returns `401 JSON` when expired. |
| `EnsurePasswordChanged.php` | Forces first-login password change (`403 JSON` for API/poll requests, redirect for HTML). |
| `CheckRole.php` | Verifies route role slug(s); logs `access_violation_role` to `audit_logs` and aborts `403`. |

---

## 6. Policies (`app/Policies/` — 6 Files)

| File | Rule Enforced (Fail-Closed & Null-Safe) |
|---|---|
| `ProjectPolicy.php` | Super Admin: all; SBU Admin: own SBU; HOD: own SBU+dept; PM: assigned projects; Employee: member projects only. |
| `TaskPolicy.php` | Employees can update progress/track time on **own assigned tasks only**; cannot delete, reassign, or change due dates. |
| `MessagePolicy.php` | Only sender or listed recipient can open a message thread. |
| `SbuPolicy.php` | Only Super Admin can rename `SBU-3`/`SBU-4`/`SBU-5` (`is_name_editable`). |
| `UserPolicy.php` | Prevents self-deactivation; SBU Admin scoped strictly to own SBU and cannot touch Super Admins. |
| `AttachmentPolicy.php` | Authorizes file downloads by checking access to the parent Task or Message. |

---

## 7. Services (`app/Services/` — 5 Files)

| File | Responsibility |
|---|---|
| `AuthSecurityService.php` | Records login/logout/failed attempts, locks account after 5 failures for `lockout_minutes` (default `15`), writes `audit_logs`. |
| `SbuIsolationService.php` | Reusable Eloquent query scoping (`scopeProjects`, `scopeTasks`, `assertSameSbu`). |
| `TaskTimerService.php` | Starts/stops `task_time_logs` in a DB transaction with `lockForUpdate()`, auto-stops previous running timer per user, computes duration server-side capped at 12 hours. |
| `FileVaultService.php` | Validates extension/MIME/size, stores randomized filenames outside `public/`, records SHA-256 hash. |
| `CsvImportExportService.php` | `sanitizeCell()` prefixes `=`, `+`, `-`, `@` with `'` to neutralize Excel formula injection. |

---

## 8. Controllers (`app/Http/Controllers/` — 18 Files)

| File | Module / Responsibility |
|---|---|
| `Controller.php` | Base controller class. |
| `LandingController.php` | M2: Public corporate landing page (`/`) loading live SBUs. |
| `FoundationController.php` | M1: `/design-system` UI verification & `/health` JSON (full on localhost/Super Admin, redacted on LAN). |
| `Auth/LoginController.php` | M3: Anti-enumeration login, lockout check, no Remember-Me, redirects to `/dashboard`. |
| `Auth/RegisterController.php` | M3+: Admin-approved Sign Up (`/register`) — forces `role=employee`, `is_active=false`, logs `account_registration_requested`. |
| `Auth/PasswordChangeController.php` | M3: Forced first-login / expired password change. |
| `Auth/PasswordResetRequestController.php` | M3: Offline reset request submission to admins. |
| `DashboardController.php` | M11: Role-scoped KPIs, charts, urgent tasks, unread mail, scoped activity. |
| `OrganisationController.php` | M5: SBU rename, department creation, employee creation (one-time temp password), CSV import (max 500 rows, BOM-stripped), Activate/Deactivate approvals. |
| `ProjectController.php` | M6: Project CRUD, filters, project member add/remove. |
| `MilestoneController.php` | M7: Project milestone timeline CRUD. |
| `TaskController.php` | M8: Tasks, progress updates, PM-only reassign/due-date, attachment uploads, server timer start/stop. |
| `MailController.php` | M9: Internal mail inbox/sent/drafts/starred/trash, compose, threads, unread count (poll-safe). |
| `NotificationController.php` | M10: Notification list, mark read/all, live JSON polling (`/notifications/poll`). |
| `AttachmentController.php` | M8/M9: Policy-checked download streaming from private storage. |
| `ReportController.php` | M12: SBU/dept/workload/status/overdue reports & formula-safe CSV export. |
| `AuditLogController.php` | M13: Super Admin (all) / SBU Admin (own SBU) audit viewer + CSV export. |
| `SecuritySettingsController.php` | M14: Password/session/lockout/upload settings, user unlock, password reset queue. |
| `AdminSecurityController.php` | M14+: Dynamic role-permission matrix, Lockdown Mode, IP allowlist, password expiry, active sessions force-logout. |

---

## 9. Form Requests, Commands & Notifications

- **Form Requests (`app/Http/Requests/` — 13 files):** `Auth/` (`ChangePasswordRequest`, `ForgotPasswordRequest`, `LoginRequest`), `Mail/StoreMessageRequest`, `Milestones/` (`StoreMilestoneRequest`, `UpdateMilestoneRequest`), `Organisation/` (`ImportEmployeesCsvRequest`, `RenameSbuRequest`, `StoreEmployeeRequest`), `Projects/` (`StoreProjectRequest`, `UpdateProjectRequest`), `Tasks/` (`StoreTaskRequest`, `UpdateTaskProgressRequest`). Each isolates input validation from controllers.
- **Console Commands (`app/Console/Commands/`):**
  - `CreateSuperAdminCommand.php` — `php artisan bel:create-super-admin` (interactive zero-hardcoded-password bootstrap).
  - `NotifyDueTasksCommand.php` — `php artisan bel:notify-due-tasks` (notifies assignees of tasks due within 2 days).
- **Notifications (`app/Notifications/`):** `PortalEventNotification.php` (database channel only — zero SMTP/cloud).

---

## 10. Frontend (`resources/views/` & `public/`)

- **Layouts (`resources/views/layouts/`):** `app.blade.php` (authenticated shell), `auth.blade.php` (split-screen auth), `public.blade.php` (landing), plus `partials/` (`sidebar`, `topbar`, `footer`).
- **Reusable Components (`resources/views/components/` — 10):** `bel-alert`, `bel-card`, `bel-data-table`, `bel-empty-state`, `bel-kpi-card`, `bel-modal`, `bel-page-header`, `bel-priority-badge`, `bel-progress-bar`, `bel-status-badge`.
- **Module Views:** `landing/index`, `foundation/index`, `auth/{login,register,forgot-password,change-password}`, `dashboards/index`, `organisation/index`, `projects/{index,show}`, `milestones/index`, `tasks/{index,show}`, `mail/{index,show}`, `notifications/index`, `reports/index`, `audit-logs/index`, `settings/{index,permissions}`, `errors/403`.
- **Local Styles (`public/css/`):** `bel-tokens.css` (design variables), `bel-base.css`, `bel-components.css`, `bel-layout.css`, `bel-landing.css`, `bel-animations.css` (respects `prefers-reduced-motion`).
- **Local Scripts (`public/js/`):** `bel-app.js` (sidebar, counters, progress bars, scroll reveal, password toggle & strength meter), `bel-poll.js` (background polling sending `X-BEL-Background-Poll: 1`).
- **Offline SVGs & Vendor (`public/images/`, `public/vendor/`):** `bel-emblem.svg`, `bel-hero-radar.svg`, Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Chart.js 4.4.4, Inter Latin WOFF2 (400–700).

---

## 11. Tests & Docs

- `tests/Feature/BelSecurityTest.php` — **8 tests / 33 assertions** (landing, 5-fail lockout, polling timeout, cross-SBU IDOR & employee limits, server timer anti-spoof, immutable audit logs, CSV formula neutralization, self-registration pending approval).
- `tests/Feature/AllRoutesSmokeTest.php` — **28 authenticated page renders (`200 OK`)** across Admin & Employee.
- `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`, `tests/TestCase.php` — Laravel base test harness.
- `docs/` — `BEL_SBU_Portal_Complete_Documentation.pdf`, `OFFLINE_DEPLOYMENT_AND_TESTING.md`, `OFFLINE_INTRANET_STATUS.md`.

---

## 12. Key Code Walkthroughs (Why They Are Written This Way)

### A. Server-Recorded Timer (`app/Services/TaskTimerService.php`)
- Uses `DB::transaction(...)` + `->lockForUpdate()` so rapid double-clicks cannot start two active timers.
- Computes `$elapsed = max(0, (int) $log->started_at->diffInSeconds($stoppedAt))` strictly on the server and caps at `max_single_session_hours` (12 h). Client-sent duration values are **never read**.

### B. Immutable Audit Log (`app/Models/AuditLog.php`)
- `booted()` hooks `static::updating` and `static::deleting` to throw `\LogicException`. Even a bug or admin action cannot alter history through Eloquent (plus MySQL `REVOKE UPDATE, DELETE` hardens it at DB level).

### C. SBU Isolation (`app/Services/SbuIsolationService.php`)
- `scopeProjects()` and `scopeTasks()` fail-closed (`$query->whereRaw('1 = 0')`) if an SBU Admin or HOD has `null` `sbu_id`/`department_id`.
- Employees always get `$query->where('assigned_to', $user->id)` — never colleagues' private tasks.

### D. Poll-Safe Idle Timeout (`app/Http/Middleware/CheckSessionTimeout.php`)
- Checks `(time() - $lastActivity) > $timeoutSeconds` on **every** request (including polls!).
- Returns `401 JSON` on timeout for polls/AJAX.
- Refreshes `bel_last_activity` **only** when `! $isPoll`.

### E. Safe Self-Registration (`app/Http/Controllers/Auth/RegisterController.php`)
- Normalizes `employee_id` uppercase, verifies `department_id` belongs to chosen `sbu_id`, hashes password with `Hash::make()`.
- Always hardcodes `'role_id' => $employeeRole->id` and `'is_active' => false` — forging `role_slug=super_admin` or `is_active=1` in DevTools is completely ignored.
