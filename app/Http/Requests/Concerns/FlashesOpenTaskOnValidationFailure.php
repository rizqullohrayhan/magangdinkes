<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;

trait FlashesOpenTaskOnValidationFailure
{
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
