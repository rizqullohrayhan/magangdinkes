<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class MasterDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    public function manage(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
