<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $activityLog->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $activityLog->placement?->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    public function update(User $user, ActivityLog $activityLog): bool
    {
        return $user->role === UserRole::INTERN
            && $user->intern !== null
            && $activityLog->placement?->intern_id === $user->intern->id;
    }

    public function delete(User $user, ActivityLog $activityLog): bool
    {
        return $this->update($user, $activityLog);
    }

    public function validateLog(User $user, ActivityLog $activityLog): bool
    {
        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && $activityLog->placement?->supervisor_id === $user->supervisor->id;
    }
}
