<?php

namespace App\Http\Requests\Hr;

use App\Enums\CertificateStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('issue', $this->route('certificate'));
    }

    public function rules(): array
    {
        $certificate = $this->route('certificate');

        return [
            'number' => ['required', 'string', 'max:100', Rule::unique('certificates', 'number')->ignore($certificate)],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'final' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'reason' => [Rule::requiredIf($certificate->status === CertificateStatus::ISSUED), 'nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'number.unique' => 'Nomor sertifikat sudah digunakan.',
            'final.mimes' => 'Sertifikat final harus berupa PDF.',
            'final.max' => 'Ukuran sertifikat final maksimal 5 MB.',
            'reason.required' => 'Alasan penggantian sertifikat wajib diisi.',
        ];
    }

    public function attributes(): array
    {
        return ['number' => 'nomor sertifikat', 'issue_date' => 'tanggal terbit', 'final' => 'sertifikat final', 'reason' => 'alasan penggantian'];
    }
}
