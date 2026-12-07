<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

/** Gates subdivision project visibility and maintenance using project ownership and placement membership. */
class ProjectPolicy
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
     * Allow hr_admin and executive to read any project, supervisors to read projects they created or in their subdivision, and interns to read projects with their placements.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Project $project Existing project targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, Project $project): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $project->created_by === $user->id
                || ($user->supervisor !== null && $project->subdivision_id === $user->supervisor->subdivision_id),
            UserRole::INTERN => $user->intern !== null
                && $project->members()->where('intern_id', $user->intern->id)->exists(),
        };
    }

    /**
     * Allow hr_admin and supervisors to create projects.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::SUPERVISOR], true);
    }

    /**
     * Allow hr_admin to update any project and supervisors to update projects they created.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Project $project Existing project targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, Project $project): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $project->created_by === $user->id,
            default => false,
        };
    }

    /**
     * Apply the same creator and role checks as project updates.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Project $project Existing project targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function delete(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }
}
