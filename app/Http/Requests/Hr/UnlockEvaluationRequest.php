<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class UnlockEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:5000']];
    }
}
