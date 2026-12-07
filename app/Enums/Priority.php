<?php

namespace App\Enums;

/** Defines tasks.priority for project work. */
enum Priority: string
{
    /** Low-priority task. */
    case LOW = 'low';
    /** Medium-priority task. */
    case MEDIUM = 'medium';
    /** High-priority task. */
    case HIGH = 'high';

    /** Return the Indonesian display label for this priority. */
    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Rendah (Low)',
            self::MEDIUM => 'Sedang (Medium)',
            self::HIGH => 'Tinggi (High)',
        };
    }

    /** Return the Bootstrap badge variant for this priority. */
    public function color(): string
    {
        return match ($this) {
            self::LOW => 'secondary',
            self::MEDIUM => 'warning',
            self::HIGH => 'danger',
        };
    }
}
