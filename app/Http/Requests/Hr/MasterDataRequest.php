<?php

namespace App\Http\Requests\Hr;

use App\Enums\InstitutionType;
use App\Services\MasterDataService;
use App\Services\RenstraImportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;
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
                'code' => ['nullable', 'string', 'max:20', $this->masterUnique('divisions', 'code', $record)],
                'name' => ['required', 'string', 'max:255'], 'alias' => ['nullable', 'string', 'max:255'], 'is_active' => ['required', 'boolean'],
            ],
            'subdivisions' => [
                'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)->whereNull('deleted_at')],
                'code' => ['nullable', 'string', 'max:20', $this->masterUnique('subdivisions', 'code', $record)],
                'name' => ['required', 'string', 'max:255'], 'alias' => ['nullable', 'string', 'max:255'], 'is_active' => ['required', 'boolean'],
            ],
            'quotas' => [
                'subdivision_id' => ['required', 'integer', Rule::exists('subdivisions', 'id')->whereNull('deleted_at')],
                'quota' => ['required', 'integer', 'min:0', 'max:65535'],
            ],
            'institutions' => [
                'name' => ['required', 'string', 'max:255', $this->masterUnique('institutions', 'name', $record)->where('type', $this->string('type')->toString())], 'type' => ['required', Rule::enum(InstitutionType::class)],
                'address' => ['nullable', 'string', 'max:5000'], 'contact' => ['nullable', 'string', 'max:50'],
            ],
            'supervisors' => [
                ...MasterDataService::SUPERVISOR_FIELDS,
                'email' => [...MasterDataService::SUPERVISOR_FIELDS['email'], Rule::unique('users', 'email')->ignore($supervisorUserId)],
                'subdivision_id' => ['nullable', 'integer', Rule::exists('subdivisions', 'id')->where('is_active', true)->whereNull('deleted_at')],
            ],
            'locations' => [
                'subdivision_id' => ['nullable', 'integer', Rule::exists('subdivisions', 'id')->whereNull('deleted_at')],
                'name' => ['required', 'string', 'max:255', $this->masterUnique('attendance_locations', 'name', $record)], 'address' => ['nullable', 'string', 'max:5000'],
                'latitude' => ['required', 'numeric', 'between:-11,6'], 'longitude' => ['required', 'numeric', 'between:95,141'],
                'radius_m' => ['required', 'integer', 'min:'.config('services.maps.radius_min', 20), 'max:'.config('services.maps.radius_max', 1000)], 'is_active' => ['required', 'boolean'],
            ],
            'grade-components' => [
                'desc_kurang' => ['nullable', 'string', 'max:300'],
                'desc_cukup' => ['nullable', 'string', 'max:300'],
                'desc_baik' => ['nullable', 'string', 'max:300'],

                'name' => ['required', 'string', 'max:255'], 'weight' => ['required', 'numeric', 'min:0', 'max:100'],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'], 'is_active' => ['required', 'boolean'],
            ],
            'renstra' => RenstraImportService::RULES,
            default => [],
        };
    }

    /** @return Unique Apply archive exclusion only for master creation. */
    private function masterUnique(string $table, string $column, ?string $record): Unique
    {
        $rule = Rule::unique($table, $column);

        return $record === null ? $rule->withoutTrashed() : $rule->ignore($record);
    }

    /** @return array Archive-specific feedback and an authorized link to the archive row. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $resource = $this->route('resource');
            $column = match ($resource) {
                'divisions', 'subdivisions' => 'code',
                'institutions', 'locations' => 'name',
                'supervisors' => 'email',
                default => null,
            };
            if ($column === null || ! isset($validator->failed()[$column]['Unique'])) {
                return;
            }

            if ($resource === 'supervisors') {
                $message = app(MasterDataService::class)->emailConflictMessage($this->input('email'));
                $archived = \App\Models\User::onlyTrashed()->where('email', $this->input('email'))->first();
            } else {
                $class = MasterDataService::ARCHIVABLE[$resource];
                $query = $class::onlyTrashed()->where($column, $this->input($column));
                if ($resource === 'institutions') {
                    $query->where('type', $this->input('type'));
                }
                $archived = $query->first();
                if (! $archived || $this->route('record') === null) {
                    return;
                }

                $message = 'Kode/nama ini dipakai oleh data yang telah diarsipkan. Pulihkan data tersebut atau gunakan nilai lain.';
            }

            $validator->errors()->forget($column);
            $validator->errors()->add($column, $message);
            if ($archived && ! $this->expectsJson()) {
                if ($resource === 'supervisors' && Gate::allows('restore', \App\Models\User::class)) {
                    $this->session()->flash('master_restore_link', route('hr.accounts.archived', ['account' => $archived->id]));
                } elseif ($resource !== 'supervisors' && Gate::allows('restore', MasterDataService::class)) {
                    $this->session()->flash('master_restore_link', route("hr.master.{$resource}.index", [
                        'archive' => 1, 'archive_record' => $archived->id,
                    ]).'#archive-'.$archived->id);
                }
            }
        }];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode ini sudah dipakai.',
            'name.unique' => 'Nama ini sudah dipakai.',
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
            'desc_kurang' => 'keterangan kurang', 'desc_cukup' => 'keterangan cukup', 'desc_baik' => 'keterangan baik',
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
