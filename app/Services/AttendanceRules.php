<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class AttendanceRules
{
    public function __construct(private readonly SettingService $settings) {}

    public function now(): Carbon
    {
        return now('Asia/Jakarta');
    }

    public function requiresPhoto(): bool
    {
        return $this->settings->getString('attendance_photo_mode', 'live_camera') !== 'off';
    }

    public function checkOutTime(Carbon $now): string
    {
        $friday = $this->settings->getString('min_check_out_time_friday');

        return $now->isFriday() && filled($friday) ? $friday : $this->settings->getString('min_check_out_time', '16:00');
    }
}
