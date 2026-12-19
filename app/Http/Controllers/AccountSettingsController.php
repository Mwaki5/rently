<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\UpdateAccountSettingsRequest;
use App\Support\AuditLogger;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AccountSettingsController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Show the form for editing account-level branding and contact details.
     */
    public function edit(Tenancy $tenancy): View
    {
        return view('account-settings.edit', [
            'account' => $tenancy->requireAccount(),
        ]);
    }

    /**
     * Update the account's branding and contact details.
     */
    public function update(UpdateAccountSettingsRequest $request, Tenancy $tenancy): RedirectResponse
    {
        $account = $tenancy->requireAccount();
        $attributes = $request->validated();
        $logo = $request->file('logo');
        $removeLogo = $request->boolean('remove_logo');

        unset($attributes['logo'], $attributes['remove_logo']);

        $oldLogoPath = $account->logo_path;
        $newLogoPath = null;

        if ($logo !== null) {
            $newLogoPath = $logo->store('account-logos', 'public');
            $attributes['logo_path'] = $newLogoPath;
        } elseif ($removeLogo) {
            $attributes['logo_path'] = null;
        }

        $account->fill($attributes);
        $changedFields = array_keys($account->getDirty());

        if ($changedFields === []) {
            return redirect()
                ->route('account.settings.edit')
                ->with('success', 'Account settings updated.');
        }

        $account->save();

        if ($newLogoPath !== null && filled($oldLogoPath) && $oldLogoPath !== $newLogoPath) {
            Storage::disk('public')->delete($oldLogoPath);
        } elseif ($newLogoPath === null && $removeLogo && filled($oldLogoPath)) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        $this->audit->log(
            AuditAction::AccountSettingsUpdated,
            $account,
            'Updated account settings ('.implode(', ', $changedFields).')',
            subject: $account,
            properties: ['fields' => $changedFields],
        );

        return redirect()
            ->route('account.settings.edit')
            ->with('success', 'Account settings updated.');
    }
}
