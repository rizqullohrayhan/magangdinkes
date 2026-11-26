<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, Task $task): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $task->project?->created_by === $user->id
                || ($user->supervisor !== null && $task->assignee?->supervisor_id === $user->supervisor->id),
            UserRole::INTERN => $user->intern !== null && $task->assignee?->intern_id === $user->intern->id,
        };
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::SUPERVISOR], true);
    }

    public function update(User $user, Task $task): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $task->project?->created_by === $user->id
                || ($user->supervisor !== null && $task->assignee?->supervisor_id === $user->supervisor->id),
            UserRole::INTERN => $user->intern !== null && $task->assignee?->intern_id === $user->intern->id,
            default => false,
        };
    }

    public function delete(User $user, Task $task): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $task->project?->created_by === $user->id,
            default => false,
        };
    }
}
