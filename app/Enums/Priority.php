<?php

namespace App\Enums;

enum Priority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Rendah (Low)',
            self::MEDIUM => 'Sedang (Medium)',
            self::HIGH => 'Tinggi (High)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::LOW => 'secondary',
            self::MEDIUM => 'warning',
            self::HIGH => 'danger',
        };
    }
}
