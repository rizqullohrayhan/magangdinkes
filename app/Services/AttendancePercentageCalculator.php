<?php

namespace App\Services;

/** Calculates the attendance percentage used by placement reporting and certificate eligibility. */
class AttendancePercentageCalculator
{
    /**
     * Divide present plus late by working days less permission and sickness. Return zero when the
     * eligible denominator is zero and otherwise round to two decimal places. The result is not capped at
     * 100.
     *
     * @param int $present Number of days classified as present.
     * @param int $late Number of days classified as late.
     * @param int $workingDays Number of scheduled working days in the measured period.
     * @param int $permission Number of excused permission days.
     * @param int $sick Number of excused sick days.
     * @return float Attendance percentage rounded to two decimal places.
     */
    public function calculate(int $present, int $late, int $workingDays, int $permission, int $sick): float
    {
        $denominator = max(0, $workingDays - $permission - $sick);

        if ($denominator === 0) {
            return 0.0;
        }

        return round((($present + $late) / $denominator) * 100, 2);
    }
}
