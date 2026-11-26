<?php

namespace App\Http\Requests\Intern;

use Illuminate\Foundation\Http\FormRequest;

class StoreCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:5000'], 'proposed_check_in_at' => ['nullable', 'date'], 'proposed_check_out_at' => ['nullable', 'date', 'after_or_equal:proposed_check_in_at']];
    }
}
