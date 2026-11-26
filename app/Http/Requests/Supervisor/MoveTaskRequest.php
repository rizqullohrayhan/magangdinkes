<?php

namespace App\Http\Requests\Supervisor;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(TaskStatus::class)], 'progress' => ['required', 'integer', 'between:0,100']];
    }
}
