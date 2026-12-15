<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventImpersonation
{
    /**
     * Keep impersonated sessions out of the super-admin area.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('impersonator_id')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Return to your admin account first.');
        }

        return redirect()
            ->route($request->user()->homeRouteName())
            ->with('error', 'Return to your admin account before using admin tools.');
    }
}
