<?php

namespace App\Enums;

/** Defines attendances.status for daily attendance and reporting. */
enum AttendanceStatus: string
{
    /** Recorded as present. */
    case PRESENT = 'present';
    /** Recorded as arriving late. */
    case LATE = 'late';
    /** Recorded outside the attendance location radius. */
    case OUTSIDERADIUS = 'outside_radius';
    /** Excused by permission. */
    case PERMISSION = 'permission';
    /** Excused due to illness. */
    case SICK = 'sick';
    /** Marked absent. */
    case ABSENT = 'absent';

    /** Return the Indonesian display label for this attendance status. */
    public function label(): string
    {
        return match ($this) {
            self::PRESENT => 'Hadir',
            self::LATE => 'Terlambat',
            self::OUTSIDERADIUS => 'Luar Radius',
            self::PERMISSION => 'Izin',
            self::SICK => 'Sakit',
            self::ABSENT => 'Alpha',
        };
    }

    /** Return the Bootstrap badge variant for this attendance status. */
    public function color(): string
    {
        return match ($this) {
            self::PRESENT => 'success',
            self::LATE => 'warning',
            self::OUTSIDERADIUS => 'warning',
            self::PERMISSION => 'primary',
            self::SICK => 'primary',
            self::ABSENT => 'danger',
        };
    }
}
