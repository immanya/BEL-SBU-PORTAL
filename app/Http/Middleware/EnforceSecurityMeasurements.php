<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnforceSecurityMeasurements
{
    public function handle(Request $request, Closure $next): Response
    {
        $hasSettings = false;
        try {
            $hasSettings = Schema::hasTable('system_settings');
        } catch (\Throwable) {
            $hasSettings = false;
        }

        if ($hasSettings) {
            // 1. Optional Intranet IP Allowlist (always allows localhost to avoid admin lockout)
            $allowlistRaw = (string) SystemSetting::getValue('ip_allowlist', '');
            if (trim($allowlistRaw) !== '') {
                $allowed = array_filter(array_map('trim', explode(',', $allowlistRaw)));
                $ip = (string) $request->ip();
                if (! in_array($ip, ['127.0.0.1', '::1'], true) && ! in_array($ip, $allowed, true)) {
                    abort(403, 'Access blocked by intranet IP allowlist policy.');
                }
            }

            // 2. Emergency Lockdown / Maintenance Mode (Super Admin remains able to operate)
            $lockdown = (bool) SystemSetting::getValue('lockdown_mode', false);
            $user = Auth::user();
            if ($lockdown && (! $user || ! $user->hasRole('super_admin')) && ! $request->routeIs('login', 'login.submit', 'logout', 'foundation.health')) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Portal is in security lockdown mode.'], 503);
                }

                return response('Portal is temporarily in security lockdown mode by the Super Administrator.', 503);
            }

            // 3. Password Expiry Enforcement
            $expiryDays = (int) SystemSetting::getValue('password_expiry_days', 0);
            if (
                $expiryDays > 0 &&
                $user &&
                $user->password_changed_at &&
                $user->password_changed_at->diffInDays(now()) >= $expiryDays &&
                ! $request->routeIs('password.change', 'password.change.update', 'logout')
            ) {
                return redirect()->route('password.change')
                    ->with('warning', "Your password expired ({$expiryDays}-day policy). Please set a new password.");
            }
        }

        $response = $next($request);

        // 4. Hardened Offline Security Response Headers
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'self';"
        );

        return $response;
    }
}
