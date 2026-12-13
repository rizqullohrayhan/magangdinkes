<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/** Authorizes explicit recovery of archived accounts. */
class UserPolicy
{
    /** @return bool Whether the actor can reset access for an archived account. */
    public function restore(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
