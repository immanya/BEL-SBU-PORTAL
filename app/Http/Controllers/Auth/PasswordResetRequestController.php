<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetRequestController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function show(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $employeeId = strtoupper(trim($request->string('employee_id')->toString()));
        $user = User::where('employee_id', $employeeId)->first();

        // Always record in the offline Admin Password Reset Queue (visible in /settings)
        $resetRequest = PasswordResetRequest::create([
            'user_id' => $user?->id,
            'employee_id' => $employeeId,
            'reason' => $request->string('reason')->trim()->toString() ?: null,
            'status' => 'pending',
            'requested_ip' => $request->ip(),
        ]);

        $this->security->log(
            $user?->id,
            $user?->sbu_id,
            'password_reset_requested',
            PasswordResetRequest::class,
            $resetRequest->id,
            "Offline password reset request submitted for Employee ID {$employeeId}.",
            [],
            ['employee_id' => $employeeId, 'status' => 'pending'],
            $request
        );

        // In offline DEMO mode only, also generate a SHA-256 hashed 30-min reset token
        // so Forgot -> Reset Password can be demonstrated end-to-end with zero SMTP.
        if (config('bel.demo_mode') && $user && $user->is_active) {
            $rawToken = Str::random(64);
            $expiryMinutes = (int) config('bel.security.reset_token_expiry_minutes', 30);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['employee_id' => $user->employee_id],
                [
                    'token_hash' => hash('sha256', $rawToken),
                    'expires_at' => now()->addMinutes($expiryMinutes),
                    'created_at' => now(),
                ]
            );

            $resetUrl = route('password.reset', ['token' => $rawToken, 'employee_id' => $user->employee_id]);
            Log::info("[BEL Offline Demo Reset Link] Employee: {$user->employee_id} -> {$resetUrl}");

            return redirect()->route('password.request')
                ->with('success', "Reset request queued for {$user->employee_id}. Because this portal runs offline without SMTP, use the demo reset link below (valid {$expiryMinutes} minutes).")
                ->with('demo_reset_url', $resetUrl);
        }

        // Strict anti-enumeration response in production mode
        return redirect()->route('login')->with(
            'success',
            'If that Employee ID exists in the directory, your password reset request has been queued for your SBU/Super Administrator.'
        );
    }
}
