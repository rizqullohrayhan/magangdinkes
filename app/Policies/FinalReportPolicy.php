<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\FinalReport;
use App\Models\User;

/** Gates intern submissions and review by the placement supervisor. */
class FinalReportPolicy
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
     * @param FinalReport $finalReport Existing final report targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, FinalReport $finalReport): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $finalReport->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $finalReport->placement?->intern_id === $user->intern->id,
        };
    }

    /**
     * Allow an intern with an intern profile to create final report records.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::INTERN && $user->intern !== null;
    }

    /**
     * Allow the assigned supervisor to review the placement's final report.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param FinalReport $finalReport Existing final report targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function review(User $user, FinalReport $finalReport): bool
    {
        if ($finalReport->placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && $finalReport->placement?->supervisor_id === $user->supervisor->id;
    }
}
