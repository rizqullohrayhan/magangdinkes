<?php

namespace App\Http\Requests\Hr;

use App\Models\AcceptanceLetter;
use App\Services\AcceptanceLetterService;
use Illuminate\Foundation\Http\FormRequest;

/** Validates SDMK contact and signer settings for acceptance letter rendering. */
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
     * Require the signer name, rank and NIP and the contact name and phone used in draft generation.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_fill_keys(array_keys(AcceptanceLetterService::CONTACT_FIELDS), ['required', 'string', 'max:255']);
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return AcceptanceLetterService::CONTACT_FIELDS;
    }
}
