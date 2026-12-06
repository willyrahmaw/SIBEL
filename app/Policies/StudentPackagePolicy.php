<?php

namespace App\Policies;

use App\Models\StudentPackage;
use App\Models\User;

class StudentPackagePolicy
{
    public function view(User $user, StudentPackage $studentPackage): bool
    {
        if ($user->isTutor()) {
            return $studentPackage->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $studentPackage->student
                ->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function adjust(User $user, StudentPackage $studentPackage): bool
    {
        return $user->isTutor() && $user->isActive() && $studentPackage->tutor_id === $user->id;
    }
}
