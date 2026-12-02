<?php

namespace App\Http\Requests\Supervisor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'supervisor';
    }

    public function rules(): array
    {
        return ['decision' => ['required', Rule::in(['approve', 'reject'])], 'note' => ['required_if:decision,reject', 'nullable', 'string', 'max:5000']];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Pilih keputusan yang akan disimpan.',
            'decision.in' => 'Keputusan harus berupa setujui atau tolak.',
            'note.required_if' => 'Alasan wajib diisi jika permohonan ditolak.',
        ];
    }
}
