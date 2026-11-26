<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case PRESENT = 'present';
    case LATE = 'late';
    case OUTSIDERADIUS = 'outside_radius';
    case PERMISSION = 'permission';
    case SICK = 'sick';
    case ABSENT = 'absent';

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
