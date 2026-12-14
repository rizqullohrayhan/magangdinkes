<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\GradeComponent;
use App\Models\User;

/** Gates supervisor evaluation work and SDMK unlocks using placements and active grade_components. */
class EvaluationPolicy
{
    /**
     * Restrict printable results to authorized viewers of locked, uncancelled placements.
     *
     * @param User $user Requesting account.
     * @param Evaluation $evaluation Bound result.
     * @return bool Whether the form may be released.
     */
    public function downloadForm(User $user, Evaluation $evaluation): bool
    {
        return $evaluation->locked_at !== null
            && $evaluation->placement !== null
            && $evaluation->placement->status !== \App\Enums\PlacementStatus::CANCELLED
            && $user->role !== UserRole::EXECUTIVE
            && $this->view($user, $evaluation);
    }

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
     * @param Evaluation $evaluation Existing evaluation targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, Evaluation $evaluation): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $user->supervisor !== null && $evaluation->placement?->supervisor_id === $user->supervisor->id,
            UserRole::INTERN => $user->intern !== null && $evaluation->placement?->intern_id === $user->intern->id,
        };
    }

    /**
     * Allow supervisors with a profile to create evaluations when active grade_component weights total 100 within an exclusive tolerance of 0.01.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && abs((float) GradeComponent::query()->active()->sum('weight') - 100) < 0.01;
    }

    /**
     * Allow the assigned supervisor to edit only evaluations with no locked_at timestamp.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Evaluation $evaluation Existing evaluation targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::SUPERVISOR
            && $user->supervisor !== null
            && $evaluation->locked_at === null
            && $evaluation->placement?->supervisor_id === $user->supervisor->id;
    }

    /**
     * Apply the same assignment and unlocked-state checks as evaluation updates.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Evaluation $evaluation Existing evaluation targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function lock(User $user, Evaluation $evaluation): bool
    {
        return $this->update($user, $evaluation);
    }

    /**
     * Allow only hr_admin to unlock evaluations that have locked_at set.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Evaluation $evaluation Existing evaluation targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function unlock(User $user, Evaluation $evaluation): bool
    {
        if ($evaluation->placement?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return $user->role === UserRole::HR_ADMIN && $evaluation->locked_at !== null;
    }
}
