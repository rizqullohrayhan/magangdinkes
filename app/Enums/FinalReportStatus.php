<?php

namespace App\Enums;

enum FinalReportStatus: string
{
    case SUBMITTED = 'submitted';
    case REVISION = 'revision';
    case APPROVED = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Diajukan',
            self::REVISION => 'Perlu Revisi',
            self::APPROVED => 'Disetujui',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SUBMITTED => 'primary',
            self::REVISION => 'warning',
            self::APPROVED => 'success',
        };
    }
}
