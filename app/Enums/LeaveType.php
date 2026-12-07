<?php

namespace App\Enums;

/** Defines leave_requests.type for permission and sick leave. */
enum LeaveType: string
{
    /** Permission for non-sickness leave. */
    case PERMISSION = 'permission';
    /** Leave due to illness. */
    case SICK = 'sick';

    /** Return the Indonesian display label for this leave type. */
    public function label(): string
    {
        return match ($this) {
            self::PERMISSION => 'Izin',
            self::SICK => 'Sakit',
        };
    }

    /** Return the Bootstrap badge variant for this leave type. */
    public function color(): string
    {
        return match ($this) {
            self::PERMISSION => 'primary',
            self::SICK => 'warning',
        };
    }
}
