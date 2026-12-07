<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/** Validates the reason for an SDMK evaluation unlock. */
class UnlockEvaluationRequest extends FormRequest
{
    /**
     * Require hr_admin.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    /**
     * Require an unlock reason between 5 and 5,000 characters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:5000']];
    }
}
