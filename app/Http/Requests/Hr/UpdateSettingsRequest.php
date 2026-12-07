<?php

namespace App\Http\Requests\Hr;

use App\Enums\UserRole;
use App\Services\SettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Validates SDMK settings used by attendance, intake and certificate eligibility. */
class UpdateSettingsRequest extends FormRequest
{
    /**
     * Require hr_admin.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::HR_ADMIN;
    }

    /**
     * Validate attendance thresholds and times, photo retention and group limits. Accept live_camera or
     * off for photo mode, and allow a nullable Friday checkout override. The after hook checks both
     * checkout cutoffs against arrival time.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'min_attendance_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'photo_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
            'application_max_members' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'working_days' => ['required', 'string', 'max:20'],
            'attendance_photo_mode' => ['sometimes', 'required', Rule::in(['live_camera', 'off'])],
            'min_check_out_time' => ['sometimes', 'required', 'date_format:H:i'],
            'min_check_out_time_friday' => ['nullable', 'date_format:H:i'],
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
            'attendance_photo_mode' => 'mode foto presensi',
            'check_in_time' => 'jam masuk',
            'min_check_out_time' => 'jam pulang minimal',
            'min_check_out_time_friday' => 'jam pulang minimal Jumat',
        ];
    }

    /**
     * Provide Indonesian messages for this form’s validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['attendance_photo_mode.in' => 'Pilih kamera langsung atau mode darurat tanpa foto.'];
    }

    /**
     * Compare the submitted check-in time to both checkout cutoffs, using stored values for omitted
     * cutoffs. Add errors for earlier nonempty cutoffs whose fields passed the base rules.
     *
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [/** Report checkout cutoffs that precede the submitted check-in time. */ function (Validator $validator): void {
            if ($validator->errors()->has('check_in_time')) {
                return;
            }
            $settings = app(SettingService::class);
            $times = [
                'min_check_out_time' => $this->input('min_check_out_time', $settings->getString('min_check_out_time', '16:00')),
                'min_check_out_time_friday' => $this->input('min_check_out_time_friday', $settings->getString('min_check_out_time_friday')),
            ];

            foreach ($times as $field => $time) {
                if (! $validator->errors()->has($field) && filled($time) && $time < $this->input('check_in_time')) {
                    $validator->errors()->add($field, ucfirst($this->attributes()[$field]).' tidak boleh lebih awal dari jam masuk.');
                }
            }
        }];
    }
}
