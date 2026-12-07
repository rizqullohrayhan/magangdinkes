<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/** Validates the SDMK application rejection reason. */
class RejectApplicationRequest extends FormRequest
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
     * Require a rejection reason between 5 and 2,000 characters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:2000']];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['reason.required' => 'Alasan penolakan wajib diisi.'];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'alasan penolakan'];
    }
}
