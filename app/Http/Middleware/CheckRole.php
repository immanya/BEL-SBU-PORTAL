<?php

namespace App\Http\Middleware;

use App\Services\AuthSecurityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function __construct(private readonly AuthSecurityService $security) {}

    /**
     * Usage on routes: ->middleware('role:super_admin,sbu_admin')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(...$roles)) {
            $this->security->log(
                $user?->id,
                $user?->sbu_id,
                'access_violation_role',
                null,
                null,
                'Blocked unauthorised role access attempt.',
                [],
                [
                    'path' => substr($request->path(), 0, 200),
                    'method' => $request->method(),
                    'actor_role' => $user?->role?->slug,
                    'required_roles' => $roles,
                ],
                $request
            );

            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
