<?php

namespace App\Http\Requests\Public;

use App\Enums\EducationLevel;
use App\Services\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $captcha = app(CaptchaService::class);

        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'student_number' => ['required', 'string', 'max:30'],
            'major' => ['required', 'string', 'max:100'],
            'education_level' => ['required', Rule::enum(EducationLevel::class)],
            'address' => ['required', 'string', 'max:5000'],
            'institution_id' => ['nullable', 'integer', Rule::exists('institutions', 'id')->whereNull('deleted_at')],
            'institution_name' => ['nullable', 'required_without:institution_id', 'string', 'max:255'],
            'preferred_subdivision_id' => ['required', 'integer', Rule::exists('subdivisions', 'id')->whereNull('deleted_at')],
            'requested_start_date' => ['required', 'date'],
            'requested_end_date' => ['required', 'date', 'after:requested_start_date'],
            'cover_letter' => ['required', 'file', 'mimes:pdf', 'max:2048'],
            'data_consent' => ['accepted'],
            $captcha->fieldName() => $captcha->rules(),
        ];
    }

    public function messages(): array
    {
        return [
            'education_level.enum' => 'Jenjang pendidikan yang dipilih tidak valid.',
            'institution_name.required_without' => 'Pilih institusi atau isi nama institusi.',
            'requested_end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'cover_letter.mimes' => 'Surat pengantar harus berupa berkas PDF.',
            'cover_letter.max' => 'Ukuran surat pengantar maksimal 2 MB.',
            'data_consent.accepted' => 'Persetujuan pemrosesan data pribadi wajib disetujui.',
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'nama lengkap', 'email' => 'email', 'phone' => 'nomor telepon',
            'student_number' => 'NIM/NIS', 'major' => 'jurusan/program studi',
            'education_level' => 'jenjang pendidikan', 'address' => 'alamat',
            'institution_id' => 'institusi', 'institution_name' => 'nama institusi',
            'preferred_subdivision_id' => 'sub-bidang pilihan',
            'requested_start_date' => 'tanggal mulai', 'requested_end_date' => 'tanggal selesai',
            'cover_letter' => 'surat pengantar', 'data_consent' => 'persetujuan data pribadi',
        ];
    }
}
