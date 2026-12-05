<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskLink;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TaskLinkService
{
    public const LIMIT = 10;

    public function add(Task $task, User $actor, array $data): void
    {
        DB::transaction(function () use ($task, $actor, $data): void {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            Gate::forUser($actor)->authorize('addLink', $task);
            if ($task->links()->count() >= self::LIMIT) {
                throw ValidationException::withMessages(['url' => 'Satu tugas hanya dapat memuat 10 tautan.']);
            }
            $task->links()->create($data + ['added_by' => $actor->id]);
        });
    }

    public function remove(Task $task, TaskLink $link, User $actor): void
    {
        DB::transaction(function () use ($task, $link, $actor): void {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            Gate::forUser($actor)->authorize('removeLink', [$task, $link]);
            $task->links()->findOrFail($link->id)->delete();
        });
    }
}
