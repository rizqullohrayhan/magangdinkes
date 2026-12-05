<?php

namespace App\Http\Requests\Hr;

use App\Enums\LetterStatus;
use App\Models\AcceptanceLetter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueAcceptanceLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', AcceptanceLetter::class) ?? false;
    }

    public function rules(): array
    {
        $letter = $this->route('letter');

        return [
            'number' => ['required', 'string', 'max:100', Rule::unique('acceptance_letters', 'number')->ignore($letter)],
            'letter_date' => ['required', 'date_format:Y-m-d'],
            'final' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'reason' => [Rule::requiredIf($letter->status === LetterStatus::ISSUED), 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'number.unique' => 'Nomor surat sudah digunakan.',
            'final.mimes' => 'Surat bertanda tangan harus berupa PDF.',
            'final.max' => 'Ukuran surat bertanda tangan maksimal 5 MB.',
            'reason.required' => 'Alasan penggantian surat wajib diisi.',
        ];
    }

    public function attributes(): array
    {
        return ['number' => 'nomor surat', 'letter_date' => 'tanggal surat', 'final' => 'surat bertanda tangan', 'reason' => 'alasan penggantian'];
    }
}
