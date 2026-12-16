<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /**
     * Determine whether the user can view any invoices.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->account_id !== null;
    }

    /**
     * Determine whether the user can view the invoice.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isOwner() && $user->account_id === $invoice->account_id;
    }

    /**
     * Determine whether the user can record a payment against the invoice.
     */
    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice)
            && $invoice->status->isOpen()
            && $invoice->balance() > 0;
    }

    /**
     * Determine whether the user can void the invoice.
     */
    public function void(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice)
            && ! $invoice->isVoided()
            && (float) $invoice->amount_paid === 0.0;
    }
}
