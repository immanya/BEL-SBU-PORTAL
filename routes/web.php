<?php

use App\Http\Controllers\AdminSecurityController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\PasswordResetRequestController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoundationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecuritySettingsController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Corporate Pages (BEL Ghaziabad Unit)
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/design-system', [FoundationController::class, 'designSystem'])->name('foundation.design-system');
Route::get('/health', [FoundationController::class, 'health'])->name('foundation.health');

/*
|--------------------------------------------------------------------------
| Unified Authentication Flow (Login, Register, Forgot & Reset Password)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:15,1')->name('login.submit');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');

    Route::get('/forgot-password', [PasswordResetRequestController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetRequestController::class, 'store'])->middleware('throttle:10,1')->name('password.request.store');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.reset.update');
});

/*
|--------------------------------------------------------------------------
| Authenticated Workspace (Active Account + 30-Min Idle Timeout Enforced)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'account.active', 'session.timeout'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/change-password', [PasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/change-password', [PasswordChangeController::class, 'update'])->name('password.change.update');

    Route::middleware('password.changed')->group(function () {
        // Role-Based Dashboard & Account Profile
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Organisation Management (Super Admin & SBU Admin)
        Route::middleware('role:super_admin,sbu_admin')->prefix('organisation')->name('organisation.')->group(function () {
            Route::get('/', [OrganisationController::class, 'index'])->name('index');
            Route::post('/departments', [OrganisationController::class, 'storeDepartment'])->name('departments.store');
            Route::post('/employees', [OrganisationController::class, 'storeEmployee'])->name('employees.store');
            Route::post('/employees/import', [OrganisationController::class, 'importEmployeesCsv'])->name('employees.import');
            Route::patch('/employees/{user}/toggle-active', [OrganisationController::class, 'toggleEmployeeActive'])->name('employees.toggle');
            Route::middleware('role:super_admin')->put('/sbus/{sbu}/rename', [OrganisationController::class, 'renameSbu'])->name('sbus.rename');
        });

        // Projects & Members
        Route::prefix('projects')->name('projects.')->group(function () {
            Route::get('/', [ProjectController::class, 'index'])->name('index');
            Route::post('/', [ProjectController::class, 'store'])->name('store');
            Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
            Route::put('/{project}', [ProjectController::class, 'update'])->name('update');
            Route::post('/{project}/members', [ProjectController::class, 'addMember'])->name('members.add');
            Route::delete('/{project}/members/{user}', [ProjectController::class, 'removeMember'])->name('members.remove');
            Route::delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');
        });

        // Milestones (employees view only milestones tied to their own assigned tasks; write is manager/admin only)
        Route::prefix('milestones')->name('milestones.')->group(function () {
            Route::get('/', [MilestoneController::class, 'index'])->name('index');
            Route::middleware('role:super_admin,sbu_admin,hod,project_manager')->group(function () {
                Route::post('/', [MilestoneController::class, 'store'])->name('store');
                Route::put('/{milestone}', [MilestoneController::class, 'update'])->name('update');
                Route::delete('/{milestone}', [MilestoneController::class, 'destroy'])->name('destroy');
            });
        });

        // Tasks, Updates, Attachments & Server-Recorded Task Timer
        Route::prefix('tasks')->name('tasks.')->group(function () {
            Route::get('/', [TaskController::class, 'index'])->name('index');
            Route::post('/', [TaskController::class, 'store'])->name('store');
            Route::get('/{task}', [TaskController::class, 'show'])->name('show');
            Route::patch('/{task}/progress', [TaskController::class, 'updateProgress'])->name('progress');
            Route::patch('/{task}/reassign', [TaskController::class, 'reassign'])->name('reassign');
            Route::patch('/{task}/due-date', [TaskController::class, 'changeDueDate'])->name('due-date');
            Route::post('/{task}/attachments', [TaskController::class, 'uploadAttachment'])->name('attachments.store');
            Route::post('/{task}/timer/start', [TaskController::class, 'startTimer'])->name('timer.start');
            Route::post('/{task}/timer/{timeLog}/stop', [TaskController::class, 'stopTimer'])->name('timer.stop');
            Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');
        });

        // Internal Intranet Mail (zero SMTP)
        Route::prefix('mail')->name('mail.')->group(function () {
            Route::get('/', [MailController::class, 'index'])->name('index');
            Route::get('/unread-count', [MailController::class, 'unreadCount'])->name('unread-count');
            Route::post('/', [MailController::class, 'store'])->name('store');
            Route::get('/{message}', [MailController::class, 'show'])->name('show');
            Route::patch('/recipients/{recipient}/star', [MailController::class, 'toggleStar'])->name('star');
            Route::patch('/recipients/{recipient}/folder', [MailController::class, 'moveFolder'])->name('folder');
        });

        // Notifications & Live Polling (excluded from idle timer)
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/poll', [NotificationController::class, 'poll'])->name('poll');
            Route::patch('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::patch('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        });

        // Reports & Formula-Safe CSV Export (restricted to Management & Admins; blocked for Employees)
        Route::middleware('role:super_admin,sbu_admin,hod,project_manager')->prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/export/{type}', [ReportController::class, 'export'])->name('export');
        });

        // Private File Vault Download (Policy-checked)
        Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');

        // Immutable Audit Logs (Super Admin system-wide, SBU Admin own SBU)
        Route::middleware('role:super_admin,sbu_admin')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.page');
            Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
            Route::get('/api/audit-logs', [AuditLogController::class, 'apiIndex'])->name('audit-logs.index');
        });

        // Super Admin Security Settings & Dynamic Permissions Matrix
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/settings', [SecuritySettingsController::class, 'page'])->name('settings.page');
            Route::put('/settings', [SecuritySettingsController::class, 'update'])->name('settings.page.update');
            Route::patch('/settings/users/{user}/unlock', [SecuritySettingsController::class, 'unlockUser'])->name('settings.unlock');
            Route::patch('/settings/reset-requests/{resetRequest}', [SecuritySettingsController::class, 'handleResetRequest'])->name('settings.reset-requests.handle');
            Route::get('/settings/permissions', [AdminSecurityController::class, 'permissionsPage'])->name('settings.permissions');
            Route::put('/settings/permissions', [AdminSecurityController::class, 'updatePermissions'])->name('settings.permissions.update');
            Route::put('/settings/controls', [AdminSecurityController::class, 'updateControls'])->name('settings.controls.update');
            Route::delete('/settings/sessions/{sessionId}', [AdminSecurityController::class, 'revokeSession'])->name('settings.sessions.revoke');
            Route::get('/api/security-settings', [SecuritySettingsController::class, 'index'])->name('settings.index');
            Route::put('/api/security-settings', [SecuritySettingsController::class, 'update'])->name('settings.update');
        });
    });
});
