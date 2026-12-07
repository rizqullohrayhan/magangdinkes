<?php

namespace App\Enums;

/** Defines institutions.type for SDMK master data. */
enum InstitutionType: string
{
    /** Senior secondary or vocational school. */
    case SCHOOL = 'school';
    /** Higher education institution. */
    case UNIVERSITY = 'university';

    /** Return the Indonesian display label for this institution type. */
    public function label(): string
    {
        return match ($this) {
            self::SCHOOL => 'Sekolah (SMA/SMK)',
            self::UNIVERSITY => 'Perguruan Tinggi',
        };
    }

    /** Return the Bootstrap badge variant for this institution type. */
    public function color(): string
    {
        return match ($this) {
            self::SCHOOL => 'secondary',
            self::UNIVERSITY => 'primary',
        };
    }
}
