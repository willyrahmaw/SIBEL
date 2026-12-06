<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    public function view(User $user, Assessment $assessment): bool
    {
        if ($user->isTutor()) {
            return $assessment->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $assessment->student
                ->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, Assessment $assessment): bool
    {
        return $user->isTutor() && $user->isActive() && $assessment->tutor_id === $user->id;
    }
}
