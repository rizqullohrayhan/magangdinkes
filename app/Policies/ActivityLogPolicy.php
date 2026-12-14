<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;

/** Gates intern activity log editing and validation by the placement supervisor. */
class ActivityLogPolicy
{
    /**
     * Allow all four roles to access the listing ability.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    /**
     * Allow hr_admin and executive to read any record, supervisors to read records for assigned placements, and interns to read records for their own placements.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param ActivityLog $activityLog Existing activity log targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, ActivityLog $activityLog): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $activityLog->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $activityLog->placement?->intern_id === $user->intern->id,
        };
    }

    /**
     * Allow an intern with an intern profile to create activity log records.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    /**
     * Allow an intern with a profile to update logs on their own placement.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param ActivityLog $activityLog Existing activity log targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, ActivityLog $activityLog): bool
    {
        if ($activityLog->placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::INTERN
            && $user->intern !== null
            && $activityLog->placement?->intern_id === $user->intern->id;
    }

    /**
     * Apply the same placement ownership check as activity log updates.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param ActivityLog $activityLog Existing activity log targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function delete(User $user, ActivityLog $activityLog): bool
    {
        return $this->update($user, $activityLog);
    }

    /**
     * Allow the assigned supervisor to validate activity on their placement.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param ActivityLog $activityLog Existing activity log targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function validateLog(User $user, ActivityLog $activityLog): bool
    {
        if ($activityLog->placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && $activityLog->placement?->supervisor_id === $user->supervisor->id;
    }
}
