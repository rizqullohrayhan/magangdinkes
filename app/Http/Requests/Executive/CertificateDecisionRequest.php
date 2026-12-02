<?php

namespace App\Http\Requests\Executive;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CertificateDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'executive';
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'rejection_reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Pilih keputusan sertifikat.',
            'decision.in' => 'Keputusan harus berupa setujui atau tolak.',
            'rejection_reason.required_if' => 'Alasan wajib diisi jika sertifikat ditolak.',
        ];
    }

    public function attributes(): array
    {
        return ['rejection_reason' => 'alasan penolakan'];
    }
}
