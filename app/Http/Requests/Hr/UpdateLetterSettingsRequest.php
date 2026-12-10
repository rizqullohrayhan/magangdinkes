<?php

namespace App\Http\Requests\Hr;

use App\Models\AcceptanceLetter;
use App\Services\AcceptanceLetterService;
use Illuminate\Foundation\Http\FormRequest;

/** Validates SDMK contact settings and signer details shared by acceptance letters and certificates. */
class UpdateLetterSettingsRequest extends FormRequest
{
    /**
     * Use AcceptanceLetterPolicy manage for the letter model.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage', AcceptanceLetter::class) ?? false;
    }

    /**
     * Require existing signer and contact details and accept an optional signer position.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...array_fill_keys(array_keys(AcceptanceLetterService::CONTACT_FIELDS), ['required', 'string', 'max:255']),
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...AcceptanceLetterService::CONTACT_FIELDS,
        ];
    }
}
