<?php

namespace App\Policies;

use App\Models\User;

/** Restricts profile viewing, changes and private photo downloads to the account owner. */
class ProfilePolicy
{
    /**
     * Check ownership and active status.
     *
     * @param User $actor
     * @param User $profile
     * @return bool
     */
    public function access(User $actor, User $profile): bool
    {
        return $actor->is_active && $actor->is($profile);
    }
}
