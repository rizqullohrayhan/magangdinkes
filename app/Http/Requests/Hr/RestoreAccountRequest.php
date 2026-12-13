<?php

namespace App\Http\Requests\Hr;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Requires SDMK authorization and an explicit role and active status for account recovery. */
class RestoreAccountRequest extends FormRequest
{
    /** @return bool Whether the requester may recover archived accounts. */
    public function authorize(): bool
    {
        return Gate::allows('restore', User::class);
    }

    /** @return array<string, array> Required account recovery decisions. */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
