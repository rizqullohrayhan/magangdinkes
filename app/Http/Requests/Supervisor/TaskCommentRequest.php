<?php

namespace App\Http\Requests\Supervisor;

use App\Http\Requests\Concerns\FlashesOpenTaskOnValidationFailure;
use Illuminate\Foundation\Http\FormRequest;

/** Validates supervisor task comments and restores the task panel on errors. */
class TaskCommentRequest extends FormRequest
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
     * Require comment text up to 5,000 characters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:5000']];
    }
}
