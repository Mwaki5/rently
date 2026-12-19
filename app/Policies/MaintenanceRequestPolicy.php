<?php

namespace App\Policies;

use App\Models\MaintenanceRequest;
use App\Models\User;

class MaintenanceRequestPolicy
{
    /**
     * Determine whether the user can view any maintenance requests.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can view the maintenance request.
     */
    public function view(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $user->isOwner() && $user->account_id === $maintenanceRequest->account_id;
    }

    /**
     * Determine whether the user can log a maintenance request.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can update the maintenance request.
     */
    public function update(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $this->view($user, $maintenanceRequest);
    }

    /**
     * Determine whether the user can delete the maintenance request.
     */
    public function delete(User $user, MaintenanceRequest $maintenanceRequest): bool
    {
        return $this->view($user, $maintenanceRequest);
    }
}
