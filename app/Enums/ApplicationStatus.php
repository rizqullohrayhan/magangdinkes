<?php

namespace App\Enums;

/** Defines applications.status and application_members.status for intake and SDMK decisions. */
enum ApplicationStatus: string
{
    /** Awaiting an SDMK decision. */
    case SUBMITTED = 'submitted';
    /** Accepted for internship. */
    case ACCEPTED = 'accepted';
    /** Rejected during verification. */
    case REJECTED = 'rejected';

    /** Return the Indonesian display label for this application status. */
    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Diajukan',
            self::ACCEPTED => 'Diterima',
            self::REJECTED => 'Ditolak',
        };
    }

    /** Return the Bootstrap badge variant for this application status. */
    public function color(): string
    {
        return match ($this) {
            self::SUBMITTED => 'primary',
            self::ACCEPTED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
