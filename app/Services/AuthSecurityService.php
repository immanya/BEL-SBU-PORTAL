<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthSecurityService
{
    public function recordFailedLogin(?User $user, string $employeeId, Request $request): array
    {
        $maxAttempts = (int) config('bel.security.max_failed_login_attempts', 5);
        $lockMinutes = (int) config('bel.security.lockout_minutes', 15);

        if (! $user) {
            $safeId = substr(preg_replace('/[^A-Za-z0-9._-]/', '', $employeeId) ?? '', 0, 40);
            $this->log(null, null, 'login_failed_unknown', null, null, "Failed sign-in for unknown Employee ID: {$safeId}", [], [], $request);

            return ['locked' => false, 'attempts' => 0, 'remaining' => null];
        }

        $attempts = $user->failed_login_attempts + 1;
        $lockedUntil = null;
        $event = 'login_failed';

        if ($attempts >= $maxAttempts) {
            $lockedUntil = now()->addMinutes($lockMinutes);
            $event = 'account_locked';
        }

        $user->forceFill([
            'failed_login_attempts' => $attempts,
            'locked_until' => $lockedUntil ?? $user->locked_until,
        ])->save();

        $this->log(
            $user->id,
            $user->sbu_id,
            $event,
            User::class,
            $user->id,
            $event === 'account_locked'
                ? "Account locked for {$lockMinutes} minutes after {$attempts} failed login attempts."
                : "Failed login attempt {$attempts} of {$maxAttempts}.",
            [],
            ['failed_login_attempts' => $attempts, 'locked_until' => $lockedUntil?->toIso8601String()],
            $request
        );

        return [
            'locked' => $event === 'account_locked',
            'attempts' => $attempts,
            'remaining' => max(0, $maxAttempts - $attempts),
        ];
    }

    public function recordSuccessfulLogin(User $user, Request $request): void
    {
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'last_activity_at' => now(),
        ])->save();

        $request->session()->regenerate();
        $request->session()->put('bel_last_activity', time());

        $this->log($user->id, $user->sbu_id, 'login_success', User::class, $user->id, 'User signed in successfully.', [], ['employee_id' => $user->employee_id], $request);
    }

    public function recordLogout(?User $user, Request $request): void
    {
        if ($user) {
            $this->log($user->id, $user->sbu_id, 'logout', User::class, $user->id, 'User signed out.', [], [], $request);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function updatePassword(User $user, string $newPassword, Request $request): void
    {
        $user->forceFill([
            'password' => Hash::make($newPassword),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $request->session()->regenerate();

        $this->log($user->id, $user->sbu_id, 'password_changed', User::class, $user->id, 'User updated their account password.', [], ['must_change_password' => false], $request);
    }

    public function log(
        ?int $actorId,
        ?int $sbuId,
        string $eventType,
        ?string $auditableType,
        ?int $auditableId,
        string $description,
        array $oldValues,
        array $newValues,
        Request $request
    ): AuditLog {
        return AuditLog::create([
            'actor_id' => $actorId,
            'sbu_id' => $sbuId,
            'event_type' => $eventType,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'description' => $description,
            'old_values' => empty($oldValues) ? null : $oldValues,
            'new_values' => empty($newValues) ? null : $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
