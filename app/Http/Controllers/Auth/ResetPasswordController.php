<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function show(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'employeeId' => strtoupper(trim((string) $request->query('employee_id', ''))),
            'minPasswordLength' => (int) config('bel.security.password_min_length', 10),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $minLen = (int) config('bel.security.password_min_length', 10);

        $request->merge([
            'employee_id' => strtoupper(trim((string) $request->input('employee_id', ''))),
        ]);

        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'employee_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'password' => ['required', 'confirmed', Password::min($minLen)->mixedCase()->numbers()->symbols()],
        ]);

        $row = DB::table('password_reset_tokens')
            ->where('employee_id', $validated['employee_id'])
            ->first();

        if (! $row || now()->greaterThan($row->expires_at) || ! hash_equals($row->token_hash, hash('sha256', $validated['token']))) {
            return back()->withInput($request->only('employee_id'))
                ->withErrors(['token' => 'This password reset link is invalid or has expired. Please submit a new request.']);
        }

        $user = User::where('employee_id', $validated['employee_id'])->first();
        if (! $user || ! $user->is_active) {
            return back()->withErrors(['employee_id' => 'Account not found or inactive.']);
        }

        DB::transaction(function () use ($user, $validated, $request) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'must_change_password' => false,
                'password_changed_at' => now(),
            ])->save();

            DB::table('password_reset_tokens')->where('employee_id', $user->employee_id)->delete();

            PasswordResetRequest::where('employee_id', $user->employee_id)
                ->where('status', 'pending')
                ->update(['status' => 'completed', 'handled_at' => now()]);

            $this->security->log(
                $user->id,
                $user->sbu_id,
                'password_reset_completed',
                User::class,
                $user->id,
                "Password reset completed via verified offline token for {$user->employee_id}.",
                [],
                ['employee_id' => $user->employee_id],
                $request
            );
        });

        return redirect()->route('login')
            ->with('success', "Password reset successfully for {$user->employee_id}. You can now sign in with your new password.");
    }
}
