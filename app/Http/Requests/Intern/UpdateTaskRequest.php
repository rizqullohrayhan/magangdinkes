<?php

namespace App\Http\Requests\Intern;

use App\Enums\TaskStatus;
use App\Http\Requests\Concerns\FlashesOpenTaskOnValidationFailure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates an intern's task progress update and restores its panel on form errors. */
class UpdateTaskRequest extends FormRequest
{
    use FlashesOpenTaskOnValidationFailure;

    /**
     * Require intern.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    /**
     * Validate TaskStatus, progress from 0 to 100 and optional comment text. The portal service enforces
     * the permitted transitions.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(TaskStatus::class)], 'progress' => ['required', 'integer', 'between:0,100'], 'comment' => ['nullable', 'string', 'max:5000']];
    }
}
