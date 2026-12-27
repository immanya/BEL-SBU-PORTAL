<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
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

        // Generic confirmation prevents Employee ID enumeration
        return redirect()->route('login')->with(
            'success',
            'If that Employee ID exists in the directory, your password reset request has been queued for your SBU/Super Administrator.'
        );
    }
}
