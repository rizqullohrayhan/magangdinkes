<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/** Supplies the Jakarta clock and configured photo and checkout requirements for intern attendance. */
class AttendanceRules
{
    /**
     * Bind attendance settings for camera and checkout rules.
     *
     * @param SettingService $settings Source of persisted workflow settings.
     */
    public function __construct(private readonly SettingService $settings) {}

    /**
     * Read the current server time in Asia/Jakarta.
     *
     * @return Carbon
     */
    public function now(): Carbon
    {
        return now('Asia/Jakarta');
    }

    /**
     * Require live photo evidence for every configured mode except off.
     *
     * @return bool
     */
    public function requiresPhoto(): bool
    {
        return $this->settings->getString('attendance_photo_mode', 'live_camera') !== 'off';
    }

    /**
     * Use a nonblank Friday minimum on Fridays, otherwise the standard cutoff defaulting to 16:00.
     *
     * @param Carbon $now Server timestamp used to derive the attendance date and applicable cutoff.
     * @return string
     */
    public function checkOutTime(Carbon $now): string
    {
        $friday = $this->settings->getString('min_check_out_time_friday');

        return $now->isFriday() && filled($friday) ? $friday : $this->settings->getString('min_check_out_time', '16:00');
    }
}
