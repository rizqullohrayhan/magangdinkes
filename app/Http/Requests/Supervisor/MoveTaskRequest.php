<?php

namespace App\Http\Requests\Supervisor;

use App\Enums\TaskStatus;
use App\Http\Requests\Concerns\FlashesOpenTaskOnValidationFailure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates status and progress posted from the supervisor's task board. */
class MoveTaskRequest extends FormRequest
{
    use FlashesOpenTaskOnValidationFailure;

    /**
     * Require supervisor.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    /**
     * Require a TaskStatus case and progress from 0 to 100.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(TaskStatus::class)], 'progress' => ['required', 'integer', 'between:0,100']];
    }
}
