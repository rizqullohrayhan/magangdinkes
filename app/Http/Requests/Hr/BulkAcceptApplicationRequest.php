<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkAcceptApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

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

    public function rules(): array
    {
        return [
            'ids' => [Rule::requiredIf(fn () => ! $this->boolean('select_all')), 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
            'select_all' => ['sometimes', 'boolean'],
            'filter' => ['sometimes', 'array'],
            'filter.status' => ['nullable', 'string', 'max:30'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'supervisor_id' => ['required', 'integer', Rule::exists('supervisors', 'id')->whereNull('deleted_at')],
            'attendance_location_id' => ['required', 'integer', Rule::exists('attendance_locations', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'use_requested_period' => ['required', 'boolean'],
            'start_date' => [Rule::requiredIf(fn () => ! $this->boolean('use_requested_period')), 'nullable', 'date_format:Y-m-d'],
            'end_date' => [Rule::requiredIf(fn () => ! $this->boolean('use_requested_period')), 'nullable', 'date_format:Y-m-d', 'after:start_date'],
        ];
    }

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
