<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LeaveRequest;
use App\Models\User;

/** Gates intern leave submission and processing by SDMK or the assigned supervisor. */
class LeaveRequestPolicy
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
     * @param LeaveRequest $leaveRequest Existing leave request targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $leaveRequest->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $leaveRequest->placement?->intern_id === $user->intern->id,
        };
    }

    /**
     * Allow an intern with an intern profile to create leave request records.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    /**
     * Allow hr_admin or the assigned supervisor to process a leave request.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param LeaveRequest $leaveRequest Existing leave request targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function process(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $leaveRequest->placement?->supervisor_id === $user->supervisor->id,
            default => false,
        };
    }
}
