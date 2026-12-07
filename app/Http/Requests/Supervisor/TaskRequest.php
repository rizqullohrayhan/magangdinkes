<?php

namespace App\Http\Requests\Supervisor;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates supervisor project task creation and editing. */
class TaskRequest extends FormRequest
{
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
     * Require title, priority and an existing placement as assignee. Allow optional status and progress
     * from 0 to 100. The service checks project membership.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'due_date' => ['nullable', 'date'],
            'assigned_to' => ['required', 'integer', 'exists:placements,id'],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'progress' => ['nullable', 'integer', 'between:0,100'],
        ];
    }
}
