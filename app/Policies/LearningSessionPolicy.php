<?php

namespace App\Policies;

use App\Models\LearningSession;
use App\Models\User;

class LearningSessionPolicy
{
    public function view(User $user, LearningSession $session): bool
    {
        if ($user->isTutor()) {
            return $session->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $session->student
                ->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, LearningSession $session): bool
    {
        return $user->isTutor() && $user->isActive() && $session->tutor_id === $user->id;
    }
}
