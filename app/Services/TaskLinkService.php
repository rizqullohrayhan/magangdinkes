<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskLink;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Manages task_links under TaskPolicy for intern and supervisor task screens. */
class TaskLinkService
{
    public const LIMIT = 10;

    /**
     * Lock the task, authorize addLink and enforce ten links per task before writing the link with its
     * author.
     *
     * @param Task $task Task targeted by a progress, link or project operation.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @param array $data Validated task link URL and any permitted label fields.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     */
    public function add(Task $task, User $actor, array $data): void
    {
        DB::transaction(/** Lock the task before applying authorization and the link count limit. */ function () use ($task, $actor, $data): void {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            Gate::forUser($actor)->authorize('addLink', $task);
            if ($task->links()->count() >= self::LIMIT) {
                throw ValidationException::withMessages(['url' => 'Satu tugas hanya dapat memuat 10 tautan.']);
            }
            $task->links()->create($data + ['added_by' => $actor->id]);
        });
    }

    /**
     * Lock the task, authorize the link author through removeLink, and delete the link through the task
     * relation.
     *
     * @param Task $task Task targeted by a progress, link or project operation.
     * @param TaskLink $link Task link whose task and author will be checked.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @return void
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     */
    public function remove(Task $task, TaskLink $link, User $actor): void
    {
        DB::transaction(/** Lock the task before authorizing and removing its link. */ function () use ($task, $link, $actor): void {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            Gate::forUser($actor)->authorize('removeLink', [$task, $link]);
            $task->links()->findOrFail($link->id)->delete();
        });
    }
}
