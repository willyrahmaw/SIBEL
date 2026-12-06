<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->isTutor()) {
            return $assignment->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $assignment->student
                ->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $user->isTutor() && $user->isActive() && $assignment->tutor_id === $user->id;
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $this->update($user, $assignment);
    }
}
