<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;

/** Validates draft scores submitted by a supervisor. */
class EvaluationDraftRequest extends FormRequest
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
     * Require a score map allowing null or numeric values from 0 to 100. EvaluationService checks the
     * submitted component IDs against the active set.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['scores' => ['required', 'array'], 'scores.*' => ['nullable', 'numeric', 'between:0,100']];
    }
}
