<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/** Gates MasterDataService abilities for SDMK master data routes. */
class MasterDataPolicy
{
    /**
     * Reserve master data listing for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve master data management for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function manage(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }
}
