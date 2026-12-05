<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskLinkRequest;
use App\Models\Task;
use App\Models\TaskLink;
use App\Services\TaskLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TaskLinkController extends Controller
{
    public function store(StoreTaskLinkRequest $request, Task $task, TaskLinkService $links): RedirectResponse
    {
        try {
            $links->add($task, $request->user(), $request->validated());
        } catch (ValidationException $error) {
            return back()->withInput()->withErrors($error->errors())->with('open_task', $task->id);
        }

        return back()->with('status', 'Tautan tugas ditambahkan.')->with('open_task', $task->id);
    }

    public function destroy(Request $request, Task $task, TaskLink $link, TaskLinkService $links): RedirectResponse
    {
        $links->remove($task, $link, $request->user());

        return back()->with('status', 'Tautan tugas dihapus.')->with('open_task', $task->id);
    }
}
