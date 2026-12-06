<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isTutor()) {
            return $invoice->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $invoice->parent_id === $user->id && $invoice->status !== InvoiceStatus::Draft;
        }

        return false;
    }

    public function manage(User $user, Invoice $invoice): bool
    {
        return $user->isTutor() && $user->isActive() && $invoice->tutor_id === $user->id;
    }

    public function submitConfirmation(User $user, Invoice $invoice): bool
    {
        return $user->isParent()
            && $user->isActive()
            && $invoice->parent_id === $user->id
            && $invoice->status->isPayable();
    }
}
