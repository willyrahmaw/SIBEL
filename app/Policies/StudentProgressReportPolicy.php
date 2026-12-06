<?php

namespace App\Policies;

use App\Models\StudentProgressReport;
use App\Models\User;

class StudentProgressReportPolicy
{
    public function view(User $user, StudentProgressReport $report): bool
    {
        if ($user->isTutor()) {
            return $report->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $report->isPublished()
                && $report->student
                    ->parents()
                    ->where('users.id', $user->id)
                    ->exists();
        }

        return false;
    }

    public function update(User $user, StudentProgressReport $report): bool
    {
        return $user->isTutor() && $user->isActive() && $report->tutor_id === $user->id;
    }
}
