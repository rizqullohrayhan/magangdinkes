<?php

namespace App\Http\Requests\Hr;

use App\Enums\InstitutionType;
use App\Services\MasterDataService;
use App\Services\RenstraImportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Selects resource-specific validation for SDMK master data forms. */
class MasterDataRequest extends FormRequest
{
    /**
     * Require hr_admin.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    /**
     * Validate active parent divisions and scoped uniqueness where applicable. Constrain location coordinates to Indonesia's bounding box and radius to configured bounds.
     * Use the linked user ID for supervisor emails and share field rules with master data imports.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $resource = (string) $this->route('resource');
        $record = $this->route('record');
        $supervisorUserId = $record === null ? null : DB::table('supervisors')->where('id', $record)->value('user_id');

        return match ($resource) {
            'divisions' => [
                'code' => ['nullable', 'string', 'max:20', Rule::unique('divisions', 'code')->ignore($record)->whereNull('deleted_at')],
                'name' => ['required', 'string', 'max:255'], 'alias' => ['nullable', 'string', 'max:255'], 'is_active' => ['required', 'boolean'],
            ],
            'subdivisions' => [
                'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)->whereNull('deleted_at')],
                'code' => ['nullable', 'string', 'max:20', Rule::unique('subdivisions', 'code')->ignore($record)->whereNull('deleted_at')],
                'name' => ['required', 'string', 'max:255'], 'alias' => ['nullable', 'string', 'max:255'], 'is_active' => ['required', 'boolean'],
            ],
            'quotas' => [
                'subdivision_id' => ['required', 'integer', Rule::exists('subdivisions', 'id')->whereNull('deleted_at')],
                'quota' => ['required', 'integer', 'min:0', 'max:65535'],
            ],
            'institutions' => [
                'name' => ['required', 'string', 'max:255'], 'type' => ['required', Rule::enum(InstitutionType::class)],
                'address' => ['nullable', 'string', 'max:5000'], 'contact' => ['nullable', 'string', 'max:50'],
            ],
            'supervisors' => [
                ...MasterDataService::SUPERVISOR_FIELDS,
                'email' => [...MasterDataService::SUPERVISOR_FIELDS['email'], Rule::unique('users', 'email')->ignore($supervisorUserId)],
                'subdivision_id' => ['nullable', 'integer', Rule::exists('subdivisions', 'id')->where('is_active', true)->whereNull('deleted_at')],
            ],
            'locations' => [
                'subdivision_id' => ['nullable', 'integer', Rule::exists('subdivisions', 'id')->whereNull('deleted_at')],
                'name' => ['required', 'string', 'max:255', Rule::unique('attendance_locations', 'name')->ignore($record)->whereNull('deleted_at')], 'address' => ['nullable', 'string', 'max:5000'],
                'latitude' => ['required', 'numeric', 'between:-11,6'], 'longitude' => ['required', 'numeric', 'between:95,141'],
                'radius_m' => ['required', 'integer', 'min:'.config('services.maps.radius_min', 20), 'max:'.config('services.maps.radius_max', 1000)], 'is_active' => ['required', 'boolean'],
            ],
            'grade-components' => [
                'name' => ['required', 'string', 'max:255'], 'weight' => ['required', 'numeric', 'min:0', 'max:100'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'], 'is_active' => ['required', 'boolean'],
            ],
            'renstra' => RenstraImportService::RULES,
            default => [],
        };
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Nama lokasi presensi sudah digunakan.',
            'latitude.between' => 'Latitude harus berada di wilayah Indonesia (-11 sampai 6).',
            'longitude.between' => 'Longitude harus berada di wilayah Indonesia (95 sampai 141).',
            'radius_m.min' => 'Radius presensi minimal '.number_format((int) config('services.maps.radius_min', 20), 0, ',', '.').' meter.',
            'radius_m.max' => 'Radius presensi maksimal '.number_format((int) config('services.maps.radius_max', 1000), 0, ',', '.').' meter.',
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'division_id' => 'bidang', 'subdivision_id' => 'sub-bidang',
            'quota' => 'jumlah kuota', 'type' => 'jenis institusi',
            'employee_number' => 'NIP', 'position' => 'jabatan', 'radius_m' => 'radius presensi',
            'sort_order' => 'urutan komponen', 'weight' => 'bobot komponen', 'is_active' => 'status aktif',
            'code' => 'kode', 'program_name' => 'program/kegiatan/subkegiatan',
            'indicator' => 'indikator program/kegiatan/subkegiatan',
        ];

        if ($this->route('resource') === 'renstra') {
            $attributes['code'] = 'kode program/kegiatan/subkegiatan';
        }

        return $attributes;
    }
}
