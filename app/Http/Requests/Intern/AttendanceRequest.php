<?php

namespace App\Http\Requests\Intern;

use App\Models\Attendance;
use App\Services\AttendanceRules;
use Illuminate\Foundation\Http\FormRequest;

/** Validates intern check-in and checkout payloads through AttendancePolicy and AttendanceRules. */
class AttendanceRequest extends FormRequest
{
    /**
     * Use AttendancePolicy create for the attendance model.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Attendance::class) ?? false;
    }

    /**
     * Require numeric coordinates in geographic bounds. Require a 64-character capture token and file up
     * to 2 MiB in camera mode, and exclude both fields when photos are disabled.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $live = app(AttendanceRules::class)->requiresPhoto();

        return [
            'capture_token' => $live ? ['required', 'string', 'size:64'] : ['exclude'],
            'photo' => $live ? ['required', 'file', 'max:2048'] : ['exclude'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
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
            'capture_token.required' => 'Ambil foto ulang',
            'capture_token.string' => 'Ambil foto ulang',
            'capture_token.size' => 'Ambil foto ulang',
            'photo.required' => 'Ambil foto langsung dari kamera.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    /**
     * Provide Indonesian field labels for validation feedback.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['photo' => 'foto presensi', 'latitude' => 'lintang GPS', 'longitude' => 'bujur GPS'];
    }
}
