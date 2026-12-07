<?php

namespace App\Enums;

/** Defines placements.status for the placement lifecycle. */
enum PlacementStatus: string
{
    /** Active placement. */
    case ACTIVE = 'active';
    /** Completed placement. */
    case COMPLETED = 'completed';
    /** Cancelled placement. */
    case CANCELLED = 'cancelled';

    /** Return the Indonesian display label for this placement status. */
    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Aktif',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    /** Return the Bootstrap badge variant for this placement status. */
    public function color(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::COMPLETED => 'primary',
            self::CANCELLED => 'danger',
        };
    }
}
