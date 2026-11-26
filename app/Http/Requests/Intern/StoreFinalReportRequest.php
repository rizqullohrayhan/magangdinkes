<?php

namespace App\Http\Requests\Intern;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinalReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    public function rules(): array
    {
        return ['file' => ['required', 'file', 'mimes:pdf', 'max:10240']];
    }
}
