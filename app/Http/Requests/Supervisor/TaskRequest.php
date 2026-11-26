<?php

namespace App\Http\Requests\Supervisor;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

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
