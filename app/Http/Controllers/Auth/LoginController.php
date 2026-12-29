<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuthSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $employeeId = strtoupper(trim($request->string('employee_id')->toString()));
        $password = $request->string('password')->toString();

        $user = User::with('role')->where('employee_id', $employeeId)->first();

        if ($user && ! $user->is_active) {
            $this->security->log($user->id, $user->sbu_id, 'login_blocked_inactive', User::class, $user->id, 'Inactive user attempted login.', [], [], $request);

            return back()->withInput($request->only('employee_id'))
                ->withErrors(['employee_id' => 'This account is inactive. Please contact your SBU Administrator.']);
        }

        if ($user && $user->isLocked()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));

            return back()->withInput($request->only('employee_id'))
                ->withErrors(['employee_id' => "Account temporarily locked after repeated failed attempts. Try again in {$minutes} minute(s) or contact your administrator."]);
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            $result = $this->security->recordFailedLogin($user, $employeeId, $request);

            if ($result['locked']) {
                $lockMins = (int) config('bel.security.lockout_minutes', 15);
                $maxAtt = (int) config('bel.security.max_failed_login_attempts', 5);

                return back()->withInput($request->only('employee_id'))
                    ->withErrors(['employee_id' => "Account locked for {$lockMins} minutes after {$maxAtt} consecutive failed sign-in attempts."]);
            }

            // Generic error message prevents user enumeration
            return back()->withInput($request->only('employee_id'))
                ->withErrors(['employee_id' => 'Invalid Employee ID or password.']);
        }

        Auth::login($user, false); // Deliberately no persistent "remember me" token for defence intranet security
        $this->security->recordSuccessfulLogin($user, $request);

        if ($user->must_change_password) {
            return redirect()->route('password.change')
                ->with('warning', 'Please change your temporary password before accessing the portal.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', "Welcome back, {$user->name}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        Auth::logout();
        $this->security->recordLogout($user, $request);

        return redirect()->route('login')->with('info', 'You have been signed out securely.');
    }
}
