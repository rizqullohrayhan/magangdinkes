<?php

namespace App\Enums;

/** Defines projects.status for subdivision project tracking. */
enum ProjectStatus: string
{
    /** Project in progress. */
    case ONGOING = 'ongoing';
    /** Completed project. */
    case COMPLETED = 'completed';
    /** Project on hold. */
    case ONHOLD = 'on_hold';

    /** Return the Indonesian display label for this project status. */
    public function label(): string
    {
        return match ($this) {
            self::ONGOING => 'Berjalan',
            self::COMPLETED => 'Selesai',
            self::ONHOLD => 'Ditunda',
        };
    }

    /** Return the Bootstrap badge variant for this project status. */
    public function color(): string
    {
        return match ($this) {
            self::ONGOING => 'primary',
            self::COMPLETED => 'success',
            self::ONHOLD => 'warning',
        };
    }
}
