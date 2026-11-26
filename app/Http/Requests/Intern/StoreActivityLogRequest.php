<?php

namespace App\Http\Requests\Intern;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    public function rules(): array
    {
        return ['date' => ['required', 'date'], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'description' => ['required', 'string', 'max:10000'], 'task_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->whereNull('deleted_at')], 'submit' => ['nullable', 'boolean']];
    }
}
