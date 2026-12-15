<?php

namespace App\Policies;

use App\Models\Lease;
use App\Models\User;

class LeasePolicy
{
    /**
     * Determine whether the user can view any leases.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can view the lease.
     */
    public function view(User $user, Lease $lease): bool
    {
        return $user->isOwner() && $user->account_id === $lease->account_id;
    }

    /**
     * Determine whether the user can update the lease terms.
     */
    public function update(User $user, Lease $lease): bool
    {
        return $this->view($user, $lease) && $lease->isActive();
    }

    /**
     * Determine whether the user can end the lease.
     */
    public function end(User $user, Lease $lease): bool
    {
        return $this->view($user, $lease) && $lease->isActive();
    }

    /**
     * Determine whether the user can issue another rent invoice.
     */
    public function issueInvoice(User $user, Lease $lease): bool
    {
        return $this->view($user, $lease) && $lease->isActive();
    }

    /**
     * Determine whether the user can record the deposit refund.
     */
    public function refund(User $user, Lease $lease): bool
    {
        return $this->view($user, $lease)
            && ! $lease->isActive()
            && ! $lease->hasRefundBeenPaid();
    }
}
