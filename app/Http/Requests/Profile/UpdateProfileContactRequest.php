<?php

namespace App\Http\Requests\Profile;

use App\Enums\UserRole;

/** Whitelists editable contact fields by role and ignores injected identity fields. */
class UpdateProfileContactRequest extends ProfileRequest
{
    /**
     * Phone is shared across roles, while address and emergency contact belong to interns.
     *
     * @return array
     */
    public function rules(): array
    {
        $phone = ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 ()-]*$/D'];
        $rules = ['phone' => $phone];

        if ($this->user()->role === UserRole::INTERN) {
            $rules += [
                'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
                'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:100'],
                'emergency_contact_relationship' => ['sometimes', 'nullable', 'string', 'max:100'],
                'emergency_contact_phone' => $phone,
            ];
        }

        return $rules;
    }
}
