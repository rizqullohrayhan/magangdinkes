<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/** Validates the SDMK certificate revocation reason. */
class RevokeCertificateRequest extends FormRequest
{
    /**
     * Use CertificatePolicy revoke on the route certificate.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()->can('revoke', $this->route('certificate'));
    }

    /**
     * Require a revocation reason up to 2,000 characters.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['revocation_reason' => ['required', 'string', 'max:2000']];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['revocation_reason' => 'alasan pencabutan'];
    }
}
