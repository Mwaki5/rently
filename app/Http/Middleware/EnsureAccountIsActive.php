<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Block users whose account is not active.
     *
     * Super admins are platform users without an account and are exempt.
     * Any existing session for a suspended or pending account is ended so a
     * status change takes effect on the next request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $user->loadMissing('account');

        if ($user->account?->isActive()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(403, 'Your account is not active.');
        }

        return redirect()
            ->route('login')
            ->withErrors([
                'login' => $user->account === null
                    ? 'Your account could not be found. Contact support.'
                    : 'Your account is not active. Contact your administrator.',
            ]);
    }
}
