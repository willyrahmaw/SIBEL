<?php

namespace App\Policies;

use App\Models\LearningMaterial;
use App\Models\User;

class LearningMaterialPolicy
{
    public function view(User $user, LearningMaterial $material): bool
    {
        if ($user->isTutor()) {
            return $material->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $material->student
                ->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, LearningMaterial $material): bool
    {
        return $user->isTutor() && $user->isActive() && $material->tutor_id === $user->id;
    }

    public function delete(User $user, LearningMaterial $material): bool
    {
        return $this->update($user, $material);
    }
}
