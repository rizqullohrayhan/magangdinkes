<?php

namespace App\Http\Requests\Profile;

use Illuminate\Validation\Rules\Password;

/** Checks the current password and applies the same minimum as password reset. */
class ChangeProfilePasswordRequest extends ProfileRequest
{
    /**
     * Accept only current and confirmed new credentials.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }
}
