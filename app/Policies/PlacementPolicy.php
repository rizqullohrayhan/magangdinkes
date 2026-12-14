<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Placement;
use App\Models\User;

/** Gates placement management for SDMK and reading by role and assignment. */
class PlacementPolicy
{
    /**
     * Allow all four roles to access the listing ability.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::HR_ADMIN,
            UserRole::EXECUTIVE,
            UserRole::SUPERVISOR,
            UserRole::INTERN,
        ], true);
    }

    /**
     * Allow hr_admin and executive to read any record, supervisors to read records for assigned placements, and interns to read records for their own placements.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Placement $placement Existing placement targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, Placement $placement): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $placement->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $placement->intern_id === $user->intern->id,
        };
    }

    /**
     * Reserve placement creation for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve placement updates for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Placement $placement Target placement supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, Placement $placement): bool
    {
        if ($placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::HR_ADMIN;
    }

    /**
     * Reserve placement deletion for hr_admin.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Placement $placement Target placement supplied to the ability; access here depends on the user role.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function delete(User $user, Placement $placement): bool
    {
        if ($placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::HR_ADMIN;
    }
}
