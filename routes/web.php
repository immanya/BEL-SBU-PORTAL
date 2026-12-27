<?php

use App\Http\Controllers\AdminSecurityController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\PasswordResetRequestController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoundationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecuritySettingsController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module 2: Public Corporate Landing Page
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('home');

/*
|--------------------------------------------------------------------------
| Module 1: Foundation, Design System & Local Health Endpoint
|--------------------------------------------------------------------------
*/
Route::get('/design-system', [FoundationController::class, 'designSystem'])->name('foundation.design-system');
Route::get('/health', [FoundationController::class, 'health'])->name('foundation.health');

/*
|--------------------------------------------------------------------------
| Module 3: Offline Authentication & Session Security
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('login.submit');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.submit');

    Route::get('/forgot-password', [PasswordResetRequestController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetRequestController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.request.store');
});

Route::middleware(['auth', 'account.active', 'session.timeout'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/change-password', [PasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/change-password', [PasswordChangeController::class, 'update'])->name('password.change.update');

    /*
    |--------------------------------------------------------------------------
    | Protected Portal Routes (Require Forced First-Login Password Change)
    |--------------------------------------------------------------------------
    */
    Route::middleware('password.changed')->group(function () {
        // Module 11: Role-Based Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Module 6: Project Management (record-level access enforced via ProjectPolicy)
        Route::prefix('projects')->name('projects.')->group(function () {
            Route::get('/', [ProjectController::class, 'index'])->name('index');
            Route::post('/', [ProjectController::class, 'store'])->name('store');
            Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
            Route::put('/{project}', [ProjectController::class, 'update'])->name('update');
            Route::post('/{project}/members', [ProjectController::class, 'addMember'])->name('members.add');
            Route::delete('/{project}/members/{user}', [ProjectController::class, 'removeMember'])->name('members.remove');
            Route::delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');
        });

        // Module 5: Organisation Management (Super Admin & SBU Admin; rename Super Admin only)
        Route::middleware('role:super_admin,sbu_admin')->prefix('organisation')->name('organisation.')->group(function () {
            Route::get('/', [OrganisationController::class, 'index'])->name('index');
            Route::post('/departments', [OrganisationController::class, 'storeDepartment'])->name('departments.store');
            Route::post('/employees', [OrganisationController::class, 'storeEmployee'])->name('employees.store');
            Route::post('/employees/import', [OrganisationController::class, 'importEmployeesCsv'])->name('employees.import');
            Route::patch('/employees/{user}/toggle-active', [OrganisationController::class, 'toggleEmployeeActive'])->name('employees.toggle');
            Route::middleware('role:super_admin')->put('/sbus/{sbu}/rename', [OrganisationController::class, 'renameSbu'])->name('sbus.rename');
        });

        // Module 7: Milestones Timeline (writes guarded via ProjectPolicy::update)
        Route::prefix('milestones')->name('milestones.')->group(function () {
            Route::get('/', [MilestoneController::class, 'index'])->name('index');
            Route::post('/', [MilestoneController::class, 'store'])->name('store');
            Route::put('/{milestone}', [MilestoneController::class, 'update'])->name('update');
            Route::delete('/{milestone}', [MilestoneController::class, 'destroy'])->name('destroy');
        });

        // Module 8: Tasks, Attachments & Server-Recorded Task Timer (`task_time_logs`)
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

        // Module 9: Internal Intranet Mail (zero SMTP; unread-count excluded from idle timer!)
        Route::prefix('mail')->name('mail.')->group(function () {
            Route::get('/', [MailController::class, 'index'])->name('index');
            Route::get('/unread-count', [MailController::class, 'unreadCount'])->name('unread-count');
            Route::post('/', [MailController::class, 'store'])->name('store');
            Route::get('/{message}', [MailController::class, 'show'])->name('show');
            Route::patch('/recipients/{recipient}/star', [MailController::class, 'toggleStar'])->name('star');
            Route::patch('/recipients/{recipient}/folder', [MailController::class, 'moveFolder'])->name('folder');
        });

        // Module 10: Notifications Centre + Live Polling (excluded from idle timer!)
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/poll', [NotificationController::class, 'poll'])->name('poll');
            Route::patch('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::patch('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        });

        // Module 12: Reports, Analytics & Formula-Safe CSV Export
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/export/{type}', [ReportController::class, 'export'])->name('export');
        });

        // Modules 8 & 9: Authorised Private File Vault Download (Policy-checked)
        Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])
            ->name('attachments.download');

        // Module 13: Audit Logs (Super Admin system-wide, SBU Admin own SBU only)
        Route::middleware('role:super_admin,sbu_admin')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.page');
            Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
            Route::get('/api/audit-logs', [AuditLogController::class, 'apiIndex'])->name('audit-logs.index');
        });

        // Module 14: Security & System Settings (Super Admin only)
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
