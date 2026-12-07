<?php

namespace App\Http\Requests\Intern;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates an intern activity log draft or submission. */
class StoreActivityLogRequest extends FormRequest
{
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
     * Require end_time later than start_time and allow only existing non-deleted tasks as optional links.
     * Placement ownership of a task is enforced by the portal service.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['date' => ['required', 'date'], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'description' => ['required', 'string', 'max:10000'], 'task_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->whereNull('deleted_at')], 'submit' => ['nullable', 'boolean']];
    }
}
