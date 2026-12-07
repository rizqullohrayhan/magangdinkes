<?php

namespace App\Http\Requests\Intern;

use Illuminate\Foundation\Http\FormRequest;

/** Validates an intern final report submission. */
class StoreFinalReportRequest extends FormRequest
{
    /**
     * Require intern.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'intern';
    }

    /**
     * Require a PDF up to 10 MiB. Version and revision eligibility are enforced by the portal service.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'mimes:pdf', 'max:10240']];
    }
}
