<?php

namespace App\Enums;

enum UserRole: string
{
    case HR_ADMIN = 'hr_admin';
    case SUPERVISOR = 'supervisor';
    case INTERN = 'intern';
    case EXECUTIVE = 'executive';

    public function label(): string
    {
        return match ($this) {
            self::HR_ADMIN => 'SDMK',
            self::SUPERVISOR => __('terms.supervisor'),
            self::INTERN => 'Peserta',
            self::EXECUTIVE => 'Pimpinan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::HR_ADMIN => 'primary',
            self::SUPERVISOR => 'warning',
            self::INTERN => 'success',
            self::EXECUTIVE => 'secondary',
        };
    }
}
