<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\ProfileUpdateRequest;
use App\Support\AuditLogger;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->fill($request->validated());

        $changedFields = array_values(array_intersect(
            array_keys($user->getDirty()),
            ['name', 'email', 'phone'],
        ));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($changedFields !== [] && $user->account_id !== null) {
            $this->audit->log(
                AuditAction::ProfileUpdated,
                (int) $user->account_id,
                'Updated profile ('.implode(', ', $changedFields).')',
                subject: $user,
                actor: $user,
                properties: ['fields' => $changedFields],
            );
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account, and the account itself when no members remain.
     */
    public function destroy(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $account = $tenancy->requireAccount();

        Auth::logout();

        DB::transaction(function () use ($user, $account): void {
            $user->delete();

            if ($account->users()->count() === 0) {
                $this->audit->log(
                    AuditAction::AccountDeleted,
                    $account,
                    "Deleted account {$account->name}",
                    subject: $account,
                    actor: $user,
                );

                $account->delete();
            }
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
