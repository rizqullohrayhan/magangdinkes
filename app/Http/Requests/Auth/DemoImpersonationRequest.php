<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates the selected demo role for the local login shortcut. */
class DemoImpersonationRequest extends FormRequest
{
    /**
     * Allow the shortcut only in the local environment with demo roles enabled.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return app()->environment('local') && (bool) config('app.demo_roles');
    }

    /**
     * Require a UserRole case.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['role' => ['required', Rule::enum(UserRole::class)]];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['role.required' => 'Pilih akun demo yang ingin digunakan.', 'role.enum' => 'Peran akun demo tidak valid.'];
    }
}
