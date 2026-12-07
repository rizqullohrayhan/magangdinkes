<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates a supervisor's final report review. */
class FinalReportDecisionRequest extends FormRequest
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
     * Allow approval or revision and require the revision note when returning the report.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['decision' => ['required', Rule::in(['approve', 'revision'])], 'revision_note' => ['required_if:decision,revision', 'nullable', 'string', 'max:5000']];
    }
}
