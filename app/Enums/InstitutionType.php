<?php

namespace App\Enums;

enum InstitutionType: string
{
    case SCHOOL = 'school';
    case UNIVERSITY = 'university';

    public function label(): string
    {
        return match ($this) {
            self::SCHOOL => 'Sekolah (SMA/SMK)',
            self::UNIVERSITY => 'Perguruan Tinggi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SCHOOL => 'secondary',
            self::UNIVERSITY => 'primary',
        };
    }
}
