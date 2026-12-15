<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Impersonation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    /**
     * Start viewing the application as another user.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        if ($request->session()->has('impersonator_id')) {
            abort(403, 'Nested impersonation is not allowed.');
        }

        if ($user->isSuperAdmin() || $user->account_id === null) {
            abort(403, 'That user cannot be impersonated.');
        }

        $user->loadMissing('account');

        if (! $user->account?->isActive()) {
            return back()->with('error', 'Only users of active accounts can be impersonated.');
        }

        $adminId = $request->user()->id;
        $userAgent = $request->userAgent();

        $impersonation = Impersonation::create([
            'admin_id' => $adminId,
            'target_user_id' => $user->id,
            'started_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent,
        ]);

        $request->session()->put([
            'impersonator_id' => $adminId,
            'impersonation_id' => $impersonation->id,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($user->homeRouteName())
            ->with('success', 'Viewing the application as '.$user->name.'.');
    }

    /**
     * Stop impersonating and return to the admin account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $adminId = $request->session()->get('impersonator_id');
        $impersonationId = $request->session()->get('impersonation_id');

        $admin = $adminId === null ? null : User::query()->find($adminId);

        if (! $admin?->isSuperAdmin()) {
            abort(403);
        }

        if ($impersonationId !== null) {
            Impersonation::query()
                ->whereKey($impersonationId)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
        }

        $request->session()->forget([
            'impersonator_id',
            'impersonation_id',
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Returned to your admin account.');
    }
}
