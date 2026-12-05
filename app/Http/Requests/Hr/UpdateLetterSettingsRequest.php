<?php

namespace App\Http\Requests\Hr;

use App\Models\AcceptanceLetter;
use App\Services\AcceptanceLetterService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLetterSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', AcceptanceLetter::class) ?? false;
    }

    public function rules(): array
    {
        return array_fill_keys(array_keys(AcceptanceLetterService::CONTACT_FIELDS), ['required', 'string', 'max:255']);
    }

    public function attributes(): array
    {
        return AcceptanceLetterService::CONTACT_FIELDS;
    }
}
