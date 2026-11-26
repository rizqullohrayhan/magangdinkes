<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $attendance->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $attendance->placement?->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    public function approve(User $user, Attendance $attendance): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $attendance->placement?->supervisor_id === $user->supervisor->id,
            default => false,
        };
    }
}
