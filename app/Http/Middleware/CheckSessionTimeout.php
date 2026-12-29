<?php

namespace App\Http\Middleware;

use App\Services\AuthSecurityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionTimeout
{
    public function __construct(private readonly AuthSecurityService $security) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $timeoutMinutes = (int) config('bel.security.session_timeout_minutes', 30);
            $timeoutSeconds = $timeoutMinutes * 60;
            $lastActivity = (int) $request->session()->get('bel_last_activity', time());
            $isPoll = $this->isBackgroundPoll($request);

            // Always enforce timeout — even on background polling requests.
            if ((time() - $lastActivity) > $timeoutSeconds) {
                $user = Auth::user();
                Auth::logout();

                $this->security->log(
                    $user?->id,
                    $user?->sbu_id,
                    'session_timeout',
                    null,
                    null,
                    "Session expired after {$timeoutMinutes} minutes of inactivity.",
                    [],
                    ['triggered_by_poll' => $isPoll],
                    $request
                );

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson() || $isPoll) {
                    return response()->json([
                        'message' => "Session expired after {$timeoutMinutes} minutes of inactivity.",
                        'redirect' => route('login'),
                    ], 401);
                }

                return redirect()->route('login')
                    ->with('warning', "Your session expired after {$timeoutMinutes} minutes of inactivity. Please sign in again.");
            }

            // CRITICAL: Background polling MUST NOT extend the idle session timeout.
            if (! $isPoll) {
                $request->session()->put('bel_last_activity', time());
                $request->user()->forceFill(['last_activity_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }

    /**
     * Detects live-update polling requests via dedicated header OR configured route patterns.
     * Note: Forging this header is fail-safe — it can only stop refreshing your own timeout,
     * never extend an expired session.
     */
    private function isBackgroundPoll(Request $request): bool
    {
        $headerName = (string) config('bel.polling.header_flag', 'X-BEL-Background-Poll');
        if ($request->headers->get($headerName) === '1') {
            return true;
        }

        $patterns = config('bel.polling.excluded_route_patterns', []);
        foreach ($patterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }
}
