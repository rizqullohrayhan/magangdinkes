<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case ONGOING = 'ongoing';
    case COMPLETED = 'completed';
    case ONHOLD = 'on_hold';

    public function label(): string
    {
        return match ($this) {
            self::ONGOING => 'Berjalan',
            self::COMPLETED => 'Selesai',
            self::ONHOLD => 'Ditunda',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ONGOING => 'primary',
            self::COMPLETED => 'success',
            self::ONHOLD => 'warning',
        };
    }
}
