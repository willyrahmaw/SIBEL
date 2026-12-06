<?php

namespace App\Policies;

use App\Models\TutoringPackage;
use App\Models\User;

class TutoringPackagePolicy
{
    public function view(User $user, TutoringPackage $package): bool
    {
        return $user->isTutor() && $package->tutor_id === $user->id;
    }

    public function update(User $user, TutoringPackage $package): bool
    {
        return $user->isTutor() && $user->isActive() && $package->tutor_id === $user->id;
    }
}
