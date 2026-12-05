<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class RevokeCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('revoke', $this->route('certificate'));
    }

    public function rules(): array
    {
        return ['revocation_reason' => ['required', 'string', 'max:2000']];
    }

    public function attributes(): array
    {
        return ['revocation_reason' => 'alasan pencabutan'];
    }
}
