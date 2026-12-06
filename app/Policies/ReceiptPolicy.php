<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    public function view(User $user, Receipt $receipt): bool
    {
        if ($user->isTutor()) {
            return $receipt->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $receipt->parent_id === $user->id;
        }

        return false;
    }
}
