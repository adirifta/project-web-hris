<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isHR();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $user->isSuperAdmin()
            || $user->id === $attendance->user_id;
    }
}
