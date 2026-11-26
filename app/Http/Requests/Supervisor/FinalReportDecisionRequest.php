<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinalReportDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    public function rules(): array
    {
        return ['decision' => ['required', Rule::in(['approve', 'revision'])], 'revision_note' => ['required_if:decision,revision', 'nullable', 'string', 'max:5000']];
    }
}
