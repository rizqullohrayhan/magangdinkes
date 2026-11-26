<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Placement;
use App\Models\User;

class PlacementPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::HR_ADMIN,
            UserRole::EXECUTIVE,
            UserRole::SUPERVISOR,
            UserRole::INTERN,
        ], true);
    }

    public function view(User $user, Placement $placement): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $placement->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $placement->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function update(User $user, Placement $placement): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function delete(User $user, Placement $placement): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
