<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class RejectApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:2000']];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Alasan penolakan wajib diisi.'];
    }

    public function attributes(): array
    {
        return ['reason' => 'alasan penolakan'];
    }
}
