<?php

namespace App\Enums;

enum EducationLevel: string
{
    case HIGH_SCHOOL = 'high_school';
    case DIPLOMA = 'diploma';
    case BACHELOR = 'bachelor';
    case MASTER = 'master';
    case DOCTORATE = 'doctorate';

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
