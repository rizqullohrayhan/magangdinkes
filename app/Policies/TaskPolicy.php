<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Task;
use App\Models\TaskLink;
use App\Models\User;

/** Gates project task access and task link changes using the assignee, project creator and link author. */
class TaskPolicy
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
     * Allow hr_admin and executive to view any task. Supervisors need project ownership or supervision of the assignee; interns must be the assignee.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Task $task Existing task targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function view(User $user, Task $task): bool
    {
        return match ($user->role) {
            UserRole::HR_ADMIN, UserRole::EXECUTIVE => true,
            UserRole::SUPERVISOR => $task->project?->created_by === $user->id
                || ($user->supervisor !== null && $task->assignee?->supervisor_id === $user->supervisor->id),
            UserRole::INTERN => $user->intern !== null && $task->assignee?->intern_id === $user->intern->id,
        };
    }

    /**
     * Allow hr_admin and supervisors to create tasks.
     *
     * @param User $user Authenticated account requesting the ability.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::HR_ADMIN, UserRole::SUPERVISOR], true);
    }

    /**
     * Allow hr_admin, the supervisor who created the project, the assignee's supervisor, or the assigned intern to update a task.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Task $task Existing task targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function update(User $user, Task $task): bool
    {
        if ($task->assignee?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $task->project?->created_by === $user->id
                || ($user->supervisor !== null && $task->assignee?->supervisor_id === $user->supervisor->id),
            UserRole::INTERN => $user->intern !== null && $task->assignee?->intern_id === $user->intern->id,
            default => false,
        };
    }

    /**
     * Allow interns and supervisors who can view the task to add links.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Task $task Existing task targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function addLink(User $user, Task $task): bool
    {
        if ($task->assignee?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return in_array($user->role, [UserRole::INTERN, UserRole::SUPERVISOR], true) && $this->view($user, $task);
    }

    /**
     * Allow an eligible link author to remove a link only from the task to which it belongs.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Task $task Existing task targeted by the request.
     * @param TaskLink $link Link whose task_id and added_by must match the task and user.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function removeLink(User $user, Task $task, TaskLink $link): bool
    {
        return $link->task_id === $task->id && $link->added_by === $user->id && $this->addLink($user, $task);
    }

    /**
     * Allow hr_admin or the supervisor who created the parent project to delete the task.
     *
     * @param User $user Authenticated account requesting the ability.
     * @param Task $task Existing task targeted by the request.
     * @return bool Whether Gate should grant the requested ability.
     */
    public function delete(User $user, Task $task): bool
    {
        if ($task->assignee?->status === \App\Enums\PlacementStatus::CANCELLED) {
            return false;
        }

        return match ($user->role) {
            UserRole::HR_ADMIN => true,
            UserRole::SUPERVISOR => $task->project?->created_by === $user->id,
            default => false,
        };
    }
}
