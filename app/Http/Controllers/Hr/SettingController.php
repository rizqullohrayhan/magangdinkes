<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UpdateLetterSettingsRequest;
use App\Http\Requests\Hr\UpdateSettingsRequest;
use App\Services\AcceptanceLetterService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(SettingService $settings): View
    {
        return view('hr.settings', [
            'minAttendancePercent' => $settings->getInt('min_attendance_percent', 80),
            'attendancePhotoMode' => $settings->getString('attendance_photo_mode', 'live_camera'),
            'minCheckOutTime' => $settings->getString('min_check_out_time', '16:00'),
            'minCheckOutTimeFriday' => $settings->getString('min_check_out_time_friday'),
            'checkInTime' => $settings->getString('check_in_time', '08:00'),
            'lateToleranceMinutes' => $settings->getInt('late_tolerance_minutes', 15),
            'photoRetentionDays' => $settings->getInt('photo_retention_days', 365),
            'applicationMaxMembers' => $settings->getInt('application_max_members', 15),
            'letterFields' => AcceptanceLetterService::CONTACT_FIELDS,
            'letterValues' => $settings->all(),
            'workingDays' => $settings->getString('working_days', '1,2,3,4,5'),
        ]);
    }

    public function updateLetters(UpdateLetterSettingsRequest $request, SettingService $settings): RedirectResponse
    {
        $settings->setMany($request->validated());

        return back()->with('status', 'Pengaturan surat penerimaan berhasil disimpan.');
    }

    public function update(UpdateSettingsRequest $request, SettingService $settings): RedirectResponse
    {
        $settings->setMany($request->validated());

        return back()->with('status', 'Pengaturan berhasil disimpan.');
    }
}
