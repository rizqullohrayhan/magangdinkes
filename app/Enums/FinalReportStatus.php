<?php

namespace App\Enums;

/** Defines final_reports.status for intern submission and supervisor review. */
enum FinalReportStatus: string
{
    /** Submitted for review. */
    case SUBMITTED = 'submitted';
    /** Returned for revision. */
    case REVISION = 'revision';
    /** Approved during review. */
    case APPROVED = 'approved';

    /** Return the Indonesian display label for this final report status. */
    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Diajukan',
            self::REVISION => 'Perlu Revisi',
            self::APPROVED => 'Disetujui',
        };
    }

    /** Return the Bootstrap badge variant for this final report status. */
    public function color(): string
    {
        return match ($this) {
            self::SUBMITTED => 'primary',
            self::REVISION => 'warning',
            self::APPROVED => 'success',
        };
    }
}
