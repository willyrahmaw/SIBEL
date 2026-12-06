<?php

namespace App\Policies;

use App\Enums\RelationStatus;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        if ($user->isTutor()) {
            return $student->tutorRelations()
                ->where('tutor_id', $user->id)
                ->exists();
        }

        if ($user->isParent()) {
            return $student->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, Student $student): bool
    {
        if (! $user->isTutor() || ! $user->isActive()) {
            return false;
        }

        return $student->tutorRelations()
            ->where('tutor_id', $user->id)
            ->where('status', RelationStatus::Active->value)
            ->exists();
    }

    public function manageRelation(User $user, Student $student): bool
    {
        if (! $user->isTutor() || ! $user->isActive()) {
            return false;
        }

        return $student->tutorRelations()
            ->where('tutor_id', $user->id)
            ->exists();
    }
}
