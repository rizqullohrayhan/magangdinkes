<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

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

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::SUPERVISOR], true);
    }

    public function update(User $user, Project $project): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $project->created_by === $user->id,
            default => false,
        };
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }
}
