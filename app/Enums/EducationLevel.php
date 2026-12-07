<?php

namespace App\Enums;

/** Defines education_level for application and intern profiles. */
enum EducationLevel: string
{
    /** Senior secondary school. */
    case HIGH_SCHOOL = 'high_school';
    /** Diploma program, D1 through D4. */
    case DIPLOMA = 'diploma';
    /** Bachelor program, S1. */
    case BACHELOR = 'bachelor';
    /** Master program, S2. */
    case MASTER = 'master';
    /** Doctoral program, S3. */
    case DOCTORATE = 'doctorate';

    /** Return the Indonesian display label for this education level. */
    public function label(): string
    {
        return match ($this) {
            self::HIGH_SCHOOL => 'SMA/SMK',
            self::DIPLOMA => 'Diploma (D1-D4)',
            self::BACHELOR => 'Sarjana (S1)',
            self::MASTER => 'Magister (S2)',
            self::DOCTORATE => 'Doktor (S3)',
        };
    }

    /** Return the Bootstrap badge variant for this education level. */
    public function color(): string
    {
        return match ($this) {
            self::HIGH_SCHOOL => 'secondary',
            self::DIPLOMA => 'primary',
            self::BACHELOR => 'primary',
            self::MASTER => 'success',
            self::DOCTORATE => 'success',
        };
    }
}
