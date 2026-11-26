<?php

namespace App\Services;

class AttendancePercentageCalculator
{
    public function calculate(int $present, int $late, int $workingDays, int $permission, int $sick): float
    {
        $denominator = max(0, $workingDays - $permission - $sick);

        if ($denominator === 0) {
            return 0.0;
        }

        return round((($present + $late) / $denominator) * 100, 2);
    }
}
