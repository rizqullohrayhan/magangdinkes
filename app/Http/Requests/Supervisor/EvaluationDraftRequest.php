<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;

class EvaluationDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    public function rules(): array
    {
        return ['scores' => ['required', 'array'], 'scores.*' => ['nullable', 'numeric', 'between:0,100']];
    }
}
