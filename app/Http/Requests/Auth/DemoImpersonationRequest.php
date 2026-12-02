<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DemoImpersonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app()->environment('local') && (bool) config('app.demo_roles');
    }

    public function rules(): array
    {
        return ['role' => ['required', Rule::enum(UserRole::class)]];
    }

    public function messages(): array
    {
        return ['role.required' => 'Pilih akun demo yang ingin digunakan.', 'role.enum' => 'Peran akun demo tidak valid.'];
    }
}
