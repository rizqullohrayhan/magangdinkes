<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcceptApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'hr_admin';
    }

    public function rules(): array
    {
        return [
            'subdivision_id' => ['required', 'integer', Rule::exists('subdivisions', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'supervisor_id' => ['required', 'integer', Rule::exists('supervisors', 'id')->whereNull('deleted_at')],
            'attendance_location_id' => ['required', 'integer', Rule::exists('attendance_locations', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    public function messages(): array
    {
        return ['end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.'];
    }

    public function attributes(): array
    {
        return [
            'subdivision_id' => 'sub-bidang penempatan', 'supervisor_id' => __('terms.supervisor_lower'),
            'attendance_location_id' => 'lokasi presensi', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai',
        ];
    }
}
