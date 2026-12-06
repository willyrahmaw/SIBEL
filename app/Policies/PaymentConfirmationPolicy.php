<?php

namespace App\Policies;

use App\Models\PaymentConfirmation;
use App\Models\User;

class PaymentConfirmationPolicy
{
    public function view(User $user, PaymentConfirmation $confirmation): bool
    {
        if ($user->isTutor()) {
            return $confirmation->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $confirmation->parent_id === $user->id;
        }

        return false;
    }

    public function review(User $user, PaymentConfirmation $confirmation): bool
    {
        return $user->isTutor() && $user->isActive() && $confirmation->tutor_id === $user->id;
    }
}
