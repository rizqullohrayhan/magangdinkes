<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskLinkRequest;
use App\Models\Task;
use App\Models\TaskLink;
use App\Services\TaskLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Connects intern and supervisor task link routes to TaskLinkService and TaskPolicy. */
class TaskLinkController extends Controller
{
    /**
     * Add a validated link under the task lock. Redirect back with validation errors or success and reopen
     * the same task panel.
     *
     * @param StoreTaskLinkRequest $request Validated store task link form request.
     * @param Task $task Route-bound task targeted by the operation.
     * @param TaskLinkService $links Task link workflow and policy enforcement.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function store(StoreTaskLinkRequest $request, Task $task, TaskLinkService $links): RedirectResponse
    {
        try {
            $links->add($task, $request->user(), $request->validated());
        } catch (ValidationException $error) {
            return back()->withInput()->withErrors($error->errors())->with('open_task', $task->id);
        }

        return back()->with('status', 'Tautan tugas ditambahkan.')->with('open_task', $task->id);
    }

    /**
     * Remove the author's link through TaskLinkService and reopen the same task panel after redirecting.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param Task $task Route-bound task targeted by the operation.
     * @param TaskLink $link Route-bound task link whose association and author are checked.
     * @param TaskLinkService $links Task link workflow and policy enforcement.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function destroy(Request $request, Task $task, TaskLink $link, TaskLinkService $links): RedirectResponse
    {
        $links->remove($task, $link, $request->user());

        return back()->with('status', 'Tautan tugas dihapus.')->with('open_task', $task->id);
    }
}
