<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    public function view(User $user, Schedule $schedule): bool
    {
        if ($user->isTutor()) {
            return $schedule->tutor_id === $user->id;
        }

        if ($user->isParent()) {
            return $schedule->student
                ->parents()
                ->where('users.id', $user->id)
                ->exists();
        }

        return false;
    }

    public function update(User $user, Schedule $schedule): bool
    {
        return $user->isTutor() && $user->isActive() && $schedule->tutor_id === $user->id;
    }
}
