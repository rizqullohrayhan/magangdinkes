<?php

namespace App\Http\Requests\Hr;

use App\Enums\LetterStatus;
use App\Models\AcceptanceLetter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates SDMK issue or replacement of an acceptance letter. */
class IssueAcceptanceLetterRequest extends FormRequest
{
    /**
     * Use AcceptanceLetterPolicy manage for the letter model.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage', AcceptanceLetter::class) ?? false;
    }

    /**
     * Require a numbered, dated final PDF up to 5 MiB. Exclude the current letter from the number
     * uniqueness check and require a reason for an issued letter replacement.
     *
     * @return array<string, mixed>
     */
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

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number.unique' => 'Nomor surat sudah digunakan.',
            'final.mimes' => 'Surat bertanda tangan harus berupa PDF.',
            'final.max' => 'Ukuran surat bertanda tangan maksimal 5 MB.',
            'reason.required' => 'Alasan penggantian surat wajib diisi.',
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['number' => 'nomor surat', 'letter_date' => 'tanggal surat', 'final' => 'surat bertanda tangan', 'reason' => 'alasan penggantian'];
    }
}
