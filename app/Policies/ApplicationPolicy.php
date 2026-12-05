<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::HR_ADMIN,
            UserRole::EXECUTIVE,
            UserRole::INTERN,
        ], true);
    }

    public function view(User $user, Application $application): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::INTERN => $user->intern !== null && $application->members()->where('intern_id', $user->intern->id)->exists(),
            default => false,
        };
    }

    public function viewGroup(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function verify(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function update(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function delete(User $user, Application $application): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
