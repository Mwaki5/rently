<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Determine whether the user can browse the payments ledger.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can view the payment and its receipt.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $user->isOwner() && $user->account_id === $payment->account_id;
    }

    /**
     * Determine whether the user can void the payment.
     *
     * Only settled money can be voided; pending collections are resolved by
     * the provider (settled) or abandoned (failed).
     */
    public function void(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment) && $payment->isSettled();
    }
}
