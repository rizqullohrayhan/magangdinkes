<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;

/** Provides task forms with a redirect that restores the open task after request validation fails. */
trait FlashesOpenTaskOnValidationFailure
{
    /**
     * Build the validation-error redirect with old input, error bag and the route task ID in flash data so
     * the task panel reopens.
     *
     * @param Validator $validator Failed validator whose error bag is attached to the task redirect.
     * @return void
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    protected function failedValidation(Validator $validator): void
    {
        $task = $this->route('task');
        $taskId = is_object($task) ? $task->getKey() : $task;
        $response = redirect($this->getRedirectUrl())
            ->withInput()
            ->withErrors($validator, $this->errorBag)
            ->with('open_task', $taskId);

        throw new ValidationException($validator, $response, $this->errorBag);
    }
}
