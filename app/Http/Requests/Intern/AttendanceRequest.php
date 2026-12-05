<?php

namespace App\Http\Requests\Intern;

use App\Models\Attendance;
use App\Services\AttendanceRules;
use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Attendance::class) ?? false;
    }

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

    public function attributes(): array
    {
        return ['photo' => 'foto presensi', 'latitude' => 'lintang GPS', 'longitude' => 'bujur GPS'];
    }
}
