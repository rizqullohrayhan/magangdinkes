<?php

namespace App\Enums;

/** Defines users.role for named dashboards, role middleware and policies. */
enum UserRole: string
{
    /** SDMK administrator. */
    case HR_ADMIN = 'hr_admin';
    /** Pembimbing supervising placements. */
    case SUPERVISOR = 'supervisor';
    /** Intern participating in a placement. */
    case INTERN = 'intern';
    /** Executive with oversight access. */
    case EXECUTIVE = 'executive';

    /** Return the Indonesian display label for this user role. */
    public function label(): string
    {
        return match ($this) {
            self::HR_ADMIN => 'SDMK',
            self::SUPERVISOR => __('terms.supervisor'),
            self::INTERN => 'Peserta',
            self::EXECUTIVE => 'Pimpinan',
        };
    }

    /** Return the Bootstrap badge variant for this user role. */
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
