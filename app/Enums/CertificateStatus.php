<?php

namespace App\Enums;

enum CertificateStatus: string
{
    case Draft = 'draft';
    case REQUESTED = 'requested';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case ISSUED = 'issued';
    case REVOKED = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::REQUESTED => 'Diajukan',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
            self::ISSUED => 'Diterbitkan',
            self::REVOKED => 'Dicabut',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::REQUESTED => 'primary',
            self::APPROVED => 'warning',
            self::REJECTED => 'danger',
            self::ISSUED => 'success',
            self::REVOKED => 'secondary',
        };
    }
}
