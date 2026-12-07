<?php

namespace App\Http\Requests\Intern;

use Illuminate\Foundation\Http\FormRequest;

/** Validates timestamps and reason for an intern attendance correction. */
class StoreCorrectionRequest extends FormRequest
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
     * Allow nullable proposed timestamps and require checkout at or after check-in when compared by the
     * validator. The portal service requires at least one proposed timestamp.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:5000'], 'proposed_check_in_at' => ['nullable', 'date'], 'proposed_check_out_at' => ['nullable', 'date', 'after_or_equal:proposed_check_in_at']];
    }
}
