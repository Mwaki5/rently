<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventImpersonationWrites
{
    public const MESSAGE = 'Impersonation is read-only. Return to your admin account to make changes.';

    /**
     * Keep impersonated sessions read-only while allowing navigation, logout and returning to admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('impersonator_id')) {
            return $next($request);
        }

        if ($request->routeIs('admin.*')) {
            return $next($request);
        }

        if ($request->isMethodSafe()) {
            if ($request->routeIs('*.create', '*.edit') && ! $request->routeIs('profile.edit')) {
                return redirect()
                    ->route($request->user()->homeRouteName())
                    ->with('error', self::MESSAGE);
            }

            return $next($request);
        }

        if ($request->routeIs('impersonation.destroy', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, self::MESSAGE);
        }

        return back()->with('error', self::MESSAGE);
    }
}
