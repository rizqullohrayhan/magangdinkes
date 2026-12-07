<?php

namespace App\Enums;

/** Defines activity_logs.status for intern submission and supervisor validation. */
enum ActivityLogStatus: string
{
    /** Draft editable work log. */
    case DRAFT = 'draft';
    /** Submitted for validation. */
    case SUBMITTED = 'submitted';
    /** Validated and approved. */
    case APPROVED = 'approved';
    /** Rejected during validation. */
    case REJECTED = 'rejected';

    /** Return the Indonesian display label for this activity log status. */
    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf',
            self::SUBMITTED => 'Diajukan',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
        };
    }

    /** Return the Bootstrap badge variant for this activity log status. */
    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::SUBMITTED => 'primary',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
