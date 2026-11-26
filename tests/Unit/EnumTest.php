<?php

namespace Tests\Unit;

use App\Enums\ActivityLogStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CertificateStatus;
use App\Enums\EducationLevel;
use App\Enums\FinalReportStatus;
use App\Enums\InstitutionType;
use App\Enums\LeaveType;
use App\Enums\PlacementStatus;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class EnumTest extends TestCase
{
    public function test_all_enums_provide_non_empty_labels_and_bootstrap_colors(): void
    {
        $enumClasses = [
            ActivityLogStatus::class,
            ApplicationStatus::class,
            ApprovalStatus::class,
            AttendanceStatus::class,
            CertificateStatus::class,
            EducationLevel::class,
            FinalReportStatus::class,
            InstitutionType::class,
            LeaveType::class,
            PlacementStatus::class,
            Priority::class,
            ProjectStatus::class,
            TaskStatus::class,
            UserRole::class,
        ];

        $allowedColors = ['primary', 'success', 'warning', 'danger', 'secondary'];

        foreach ($enumClasses as $enumClass) {
            $cases = $enumClass::cases();
            $this->assertNotEmpty($cases, "{$enumClass} should have cases.");

            foreach ($cases as $case) {
                $this->assertIsString($case->value);
                $this->assertNotSame('', $case->label(), "{$enumClass}::{$case->name} label is empty.");
                $this->assertContains($case->color(), $allowedColors, "{$enumClass}::{$case->name} has invalid color.");
            }
        }
    }
}
