<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (
            $user &&
            $user->must_change_password &&
            ! $request->routeIs('password.change', 'password.change.update', 'logout')
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Password change required before accessing portal endpoints.',
                    'redirect' => route('password.change'),
                ], 403);
            }

            return redirect()->route('password.change')
                ->with('warning', 'Security policy requires changing your temporary password before continuing.');
        }

        return $next($request);
    }
}
