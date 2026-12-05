<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UpdateLetterSettingsRequest;
use App\Services\AcceptanceLetterService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(SettingService $settings): View
    {
        return view('hr.settings', [
            'minAttendancePercent' => $settings->getInt('min_attendance_percent', 80),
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

    public function update(Request $request, SettingService $settings): RedirectResponse
    {
        $validated = $request->validate([
            'min_attendance_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'photo_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
            'application_max_members' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'working_days' => ['required', 'string', 'max:20'],
        ]);

        $settings->setMany($validated);

        return back()->with('status', 'Pengaturan berhasil disimpan.');
    }
}
