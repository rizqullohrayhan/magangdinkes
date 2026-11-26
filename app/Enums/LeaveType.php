<?php

namespace App\Enums;

enum LeaveType: string
{
    case PERMISSION = 'permission';
    case SICK = 'sick';

    public function label(): string
    {
        return match ($this) {
            self::PERMISSION => 'Izin',
            self::SICK => 'Sakit',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PERMISSION => 'primary',
            self::SICK => 'warning',
        };
    }
}
