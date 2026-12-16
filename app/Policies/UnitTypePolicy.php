<?php

namespace App\Policies;

use App\Models\UnitType;
use App\Models\User;

class UnitTypePolicy
{
    /**
     * Determine whether the user can view any unit types.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can view the unit type.
     */
    public function view(User $user, UnitType $unitType): bool
    {
        return $user->account_id === $unitType->account_id;
    }

    /**
     * Determine whether the user can create unit types.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can update the unit type.
     */
    public function update(User $user, UnitType $unitType): bool
    {
        return $user->account_id === $unitType->account_id;
    }

    /**
     * Determine whether the user can delete the unit type.
     */
    public function delete(User $user, UnitType $unitType): bool
    {
        return $user->account_id === $unitType->account_id;
    }
}
