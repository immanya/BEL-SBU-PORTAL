<?php

namespace App\Http\Controllers;

use App\Models\PasswordResetRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SecuritySettingsController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function page(): View
    {
        $settings = [
            'max_failed_login_attempts' => SystemSetting::getValue('max_failed_login_attempts', config('bel.security.max_failed_login_attempts', 5)),
            'lockout_minutes' => SystemSetting::getValue('lockout_minutes', config('bel.security.lockout_minutes', 30)),
            'session_timeout_minutes' => SystemSetting::getValue('session_timeout_minutes', config('bel.security.session_timeout_minutes', 30)),
            'password_min_length' => SystemSetting::getValue('password_min_length', config('bel.security.password_min_length', 10)),
            'max_upload_kb' => SystemSetting::getValue('max_upload_kb', config('bel.uploads.max_size_kb', 10240)),
            'polling_interval_seconds' => SystemSetting::getValue('polling_interval_seconds', config('bel.polling.interval_seconds', 30)),
            'max_single_timer_hours' => SystemSetting::getValue('max_single_timer_hours', config('bel.task_timer.max_single_session_hours', 12)),
        ];

        $lockedUsers = User::with('sbu:id,name')
            ->whereNotNull('locked_until')
            ->where('locked_until', '>', now())
            ->orderBy('locked_until')
            ->get();

        $resetRequests = PasswordResetRequest::with('user:id,employee_id,name')
            ->latest()
            ->limit(25)
            ->get();

        return view('settings.index', [
            'settings' => $settings,
            'lockedUsers' => $lockedUsers,
            'resetRequests' => $resetRequests,
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json(SystemSetting::orderBy('key')->get());
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'max_failed_login_attempts' => ['required', 'integer', 'min:3', 'max:10'],
            'lockout_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'session_timeout_minutes' => ['required', 'integer', 'min:10', 'max:120'],
            'password_min_length' => ['required', 'integer', 'min:8', 'max:32'],
            'max_upload_kb' => ['required', 'integer', 'min:512', 'max:51200'],
            'polling_interval_seconds' => ['sometimes', 'integer', 'min:15', 'max:300'],
            'max_single_timer_hours' => ['sometimes', 'integer', 'min:1', 'max:24'],
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'value_type' => 'int', 'updated_by' => $request->user()->id]
            );
        }

        $this->security->log(
            $request->user()->id, null, 'security_settings_updated', SystemSetting::class, null,
            'System security settings updated by Super Admin.', [], $validated, $request
        );

        if ($request->expectsJson()) {
            return response()->json(['status' => 'updated', 'settings' => $validated]);
        }

        return back()->with('success', 'Security & system settings saved.');
    }

    public function unlockUser(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();

        $this->security->log(
            $request->user()->id, $user->sbu_id, 'account_unlocked', User::class, $user->id,
            "Manually unlocked account {$user->employee_id}.", [], [], $request
        );

        return back()->with('success', "Unlocked {$user->employee_id}.");
    }

    public function handleResetRequest(Request $request, PasswordResetRequest $resetRequest): RedirectResponse
    {
        $validated = $request->validate(['decision' => ['required', 'in:approved,rejected']]);

        abort_if($resetRequest->status !== 'pending', 422, 'This reset request has already been handled.');

        $resetRequest->forceFill([
            'status' => $validated['decision'],
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ])->save();

        if ($validated['decision'] === 'approved' && $resetRequest->user) {
            $tempPassword = Str::password(14, letters: true, numbers: true, symbols: true, spaces: false);
            $resetRequest->user->forceFill([
                'password' => Hash::make($tempPassword),
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'must_change_password' => true,
            ])->save();

            $this->security->log(
                $request->user()->id, $resetRequest->user->sbu_id, 'password_reset_approved',
                PasswordResetRequest::class, $resetRequest->id,
                "Approved offline reset request for {$resetRequest->employee_id}.", [], [], $request
            );

            return back()->with('success', "Reset approved for {$resetRequest->employee_id}. One-time temporary password (shown once): {$tempPassword}");
        }

        $this->security->log(
            $request->user()->id, $resetRequest->user?->sbu_id, 'password_reset_rejected',
            PasswordResetRequest::class, $resetRequest->id,
            "Rejected offline reset request for {$resetRequest->employee_id}.", [], [], $request
        );

        return back()->with('info', "Reset request for {$resetRequest->employee_id} marked rejected.");
    }
}
