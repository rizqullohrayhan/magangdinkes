<?php

namespace Tests\Unit;

use App\Services\AttendancePercentageCalculator;
use PHPUnit\Framework\TestCase;

class AttendancePercentageCalculatorTest extends TestCase
{
    public function test_percentage_uses_present_and_late_over_workdays_less_permission_and_sick(): void
    {
        $this->assertSame(90.0, (new AttendancePercentageCalculator)->calculate(8, 1, 12, 1, 1));
    }

    public function test_zero_eligible_workdays_returns_zero(): void
    {
        $this->assertSame(0.0, (new AttendancePercentageCalculator)->calculate(0, 0, 2, 1, 1));
    }
}
