<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->isTutor() && $expense->tutor_id === $user->id;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->isTutor() && $user->isActive() && $expense->tutor_id === $user->id;
    }
}
