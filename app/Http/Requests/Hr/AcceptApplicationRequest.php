<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcceptApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verify', $this->route('application')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $members = $this->input('members');
        if (! is_array($members)) {
            return;
        }

        foreach ($members as &$member) {
            if (is_array($member) && is_bool($member['accepted'] ?? null)) {
                $member['accepted'] = (int) $member['accepted'];
            }
        }

        $this->merge(['members' => $members]);
    }

    public function rules(): array
    {
        $placement = $this->placementRules();
        if (! $this->exists('members') && $this->route('application')->members()->count() === 1) {
            return $placement;
        }

        $rules = [
            'members' => ['required', 'array'],
            'members.*' => ['required', 'array:accepted,subdivision_id,supervisor_id,attendance_location_id,start_date,end_date,rejection_reason'],
            'members.*.accepted' => ['required', 'boolean'],
            'members.*.rejection_reason' => ['exclude_unless:members.*.accepted,0', 'required', 'string', 'max:2000'],
        ];
        $placement['end_date'] = ['required', 'date_format:Y-m-d', 'after:members.*.start_date'];

        foreach ($placement as $field => $fieldRules) {
            $rules["members.*.{$field}"] = ['exclude_unless:members.*.accepted,1', ...$fieldRules];
        }

        return $rules;
    }

    protected function placementRules(): array
    {
        return [
            'subdivision_id' => ['required', 'integer', Rule::exists('subdivisions', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'supervisor_id' => ['required', 'integer', Rule::exists('supervisors', 'id')->whereNull('deleted_at')],
            'attendance_location_id' => ['required', 'integer', Rule::exists('attendance_locations', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'members.*.end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
            'members.*.rejection_reason.required' => 'Alasan penolakan anggota wajib diisi.',
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'subdivision_id' => 'sub-bidang penempatan', 'supervisor_id' => __('terms.supervisor_lower'),
            'attendance_location_id' => 'lokasi presensi', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai',
        ];

        foreach ($attributes as $field => $label) {
            $attributes["members.*.{$field}"] = $label;
        }

        return $attributes + ['members' => 'keputusan anggota', 'members.*.accepted' => 'keputusan penerimaan', 'members.*.rejection_reason' => 'alasan penolakan'];
    }
}
