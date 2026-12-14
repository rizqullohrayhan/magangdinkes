<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/** Authorizes explicit recovery of archived accounts. */
class UserPolicy
{
    /** Allow SDMK to assist only participants and supervisors other than themselves. */
    public function assistEmail(User $actor, User $account): bool
    {
        return $actor->role === UserRole::HR_ADMIN && ! $actor->is($account)
            && in_array($account->role, [UserRole::INTERN, UserRole::SUPERVISOR], true);
    }

    /** @return bool Whether the actor can reset access for an archived account. */
    public function restore(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
