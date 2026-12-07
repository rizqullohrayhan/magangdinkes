<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates SDMK bulk acceptance using shared placement resources. */
class BulkAcceptApplicationRequest extends FormRequest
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
     * Normalize submitted selection and requested-period flags before applying conditional validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $merged = [];
        if ($this->has('select_all')) {
            $merged['select_all'] = $this->boolean('select_all');
        }
        if ($this->has('use_requested_period')) {
            $merged['use_requested_period'] = $this->boolean('use_requested_period');
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * Require distinct explicit IDs unless select_all is enabled. Require a supervisor and active
     * attendance location. Require both override dates when requested periods are disabled and enforce a
     * strictly later end date.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => [Rule::requiredIf(/** Require explicit IDs when filtered selection is disabled. */ fn () => ! $this->boolean('select_all')), 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
            'select_all' => ['sometimes', 'boolean'],
            'filter' => ['sometimes', 'array'],
            'filter.status' => ['nullable', 'string', 'max:30'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'supervisor_id' => ['required', 'integer', Rule::exists('supervisors', 'id')->whereNull('deleted_at')],
            'attendance_location_id' => ['required', 'integer', Rule::exists('attendance_locations', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'use_requested_period' => ['required', 'boolean'],
            'start_date' => [Rule::requiredIf(/** Require an override start date when requested periods are disabled. */ fn () => ! $this->boolean('use_requested_period')), 'nullable', 'date_format:Y-m-d'],
            'end_date' => [Rule::requiredIf(/** Require an override end date when requested periods are disabled. */ fn () => ! $this->boolean('use_requested_period')), 'nullable', 'date_format:Y-m-d', 'after:start_date'],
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
            'ids.required' => 'Pilih minimal satu pengajuan.',
            'ids.min' => 'Pilih minimal satu pengajuan.',
            'ids.max' => 'Maksimal 200 pengajuan dapat diproses dalam satu aksi.',
            'supervisor_id.required' => 'Pilih '.__('terms.supervisor_lower').' untuk penempatan.',
            'attendance_location_id.required' => 'Pilih lokasi presensi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ];
    }
}
