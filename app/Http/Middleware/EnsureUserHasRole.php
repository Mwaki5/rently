<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Restrict a route group to one or more user roles.
     *
     * Users who are signed in but belong to another area are sent to their
     * own home page instead of seeing a dead end.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if (! in_array($user->role->value, $roles, true)) {
            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->route($user->homeRouteName());
        }

        return $next($request);
    }
}
