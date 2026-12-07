<?php

namespace App\Http\Requests\Public;

use App\Enums\EducationLevel;
use App\Services\CaptchaService;
use App\Services\SettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates public group applications, cover letters and consent for ApplicationWorkflowService. */
class StoreApplicationRequest extends FormRequest
{
    /**
     * Allow public submissions to enter validation.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Require a list within the configured member limit, with case-insensitively distinct emails and
     * student numbers. Require a named institution when none is selected, a strictly later placement end,
     * a cover letter dated no later than today, a PDF up to 2 MiB, consent and the configured CAPTCHA. The optional address passes validation but the application workflow does not persist it.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $captcha = app(CaptchaService::class);

        return [
            'members' => ['required', 'array', 'list', 'min:1', 'max:'.app(SettingService::class)->getInt('application_max_members', 15)],
            'members.*' => ['required', 'array:full_name,email,phone,student_number,major,education_level'],
            'members.*.full_name' => ['required', 'string', 'max:255'],
            'members.*.email' => ['required', 'email', 'max:255', 'distinct:ignore_case'],
            'members.*.phone' => ['required', 'string', 'max:20'],
            'members.*.student_number' => ['required', 'string', 'max:30', 'distinct:ignore_case'],
            'members.*.major' => ['required', 'string', 'max:100'],
            'members.*.education_level' => ['required', Rule::enum(EducationLevel::class)],
            'cover_letter_number' => ['required', 'string', 'max:255'],
            'cover_letter_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'cover_letter_signer_position' => ['required', 'string', 'max:255'],
            'cover_letter_place' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'institution_id' => ['nullable', 'integer', Rule::exists('institutions', 'id')->whereNull('deleted_at')],
            'institution_name' => ['nullable', 'required_without:institution_id', 'string', 'max:255'],
            'preferred_subdivision_id' => ['required', 'integer', Rule::exists('subdivisions', 'id')->whereNull('deleted_at')],
            'requested_start_date' => ['required', 'date_format:Y-m-d'],
            'requested_end_date' => ['required', 'date_format:Y-m-d', 'after:requested_start_date'],
            'cover_letter' => ['required', 'file', 'mimes:pdf', 'max:2048'],
            'data_consent' => ['accepted'],
            $captcha->fieldName() => $captcha->rules(),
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
            'members.*.education_level.enum' => 'Jenjang pendidikan yang dipilih tidak valid.',
            'members.*.student_number.distinct' => 'NIM/NIS sudah digunakan pada baris anggota lain.',
            'members.*.email.distinct' => 'Email sudah digunakan pada baris anggota lain.',
            'members.max' => 'Jumlah anggota maksimal :max orang.',
            'members.required' => 'Isi data minimal satu anggota.',
            'cover_letter_date.before_or_equal' => 'Tanggal surat tidak boleh melewati hari ini.',
            'institution_name.required_without' => 'Pilih institusi atau isi nama institusi.',
            'requested_end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'cover_letter.mimes' => 'Surat pengantar harus berupa berkas PDF.',
            'cover_letter.max' => 'Ukuran surat pengantar maksimal 2 MB.',
            'data_consent.accepted' => 'Persetujuan pemrosesan data pribadi wajib disetujui.',
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'members.*.full_name' => 'nama lengkap', 'members.*.email' => 'email', 'members.*.phone' => 'nomor telepon',
            'members.*.student_number' => 'NIM/NIS', 'members.*.major' => 'jurusan/program studi',
            'members.*.education_level' => 'jenjang pendidikan', 'address' => 'alamat',
            'institution_id' => 'institusi', 'institution_name' => 'nama institusi',
            'preferred_subdivision_id' => 'sub-bidang pilihan',
            'requested_start_date' => 'tanggal mulai', 'requested_end_date' => 'tanggal selesai',
            'members' => 'anggota', 'members.*' => 'data anggota',
            'cover_letter_number' => 'nomor surat', 'cover_letter_date' => 'tanggal surat',
            'cover_letter_signer_position' => 'jabatan penanda tangan', 'cover_letter_place' => 'lokasi surat',
            'cover_letter' => 'surat pengantar', 'data_consent' => 'persetujuan data pribadi',
        ];
    }
}
