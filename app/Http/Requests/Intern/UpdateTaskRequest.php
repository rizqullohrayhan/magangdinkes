<?php

namespace App\Http\Requests\Intern;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(TaskStatus::class)], 'progress' => ['required', 'integer', 'between:0,100'], 'comment' => ['nullable', 'string', 'max:5000']];
    }
}
