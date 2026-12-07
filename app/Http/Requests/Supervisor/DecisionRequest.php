<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates supervisor attendance, leave and activity log decisions. */
class DecisionRequest extends FormRequest
{
    /**
     * Require supervisor.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    /**
     * Allow approve or reject and require a note on rejection.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['decision' => ['required', Rule::in(['approve', 'reject'])], 'note' => ['required_if:decision,reject', 'nullable', 'string', 'max:5000']];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Pilih keputusan yang akan disimpan.',
            'decision.in' => 'Keputusan harus berupa setujui atau tolak.',
            'note.required_if' => 'Alasan wajib diisi jika permohonan ditolak.',
        ];
    }
}
