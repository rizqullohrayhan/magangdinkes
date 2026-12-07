<?php

namespace App\Enums;

/** Defines certificates.status for SDMK issuance and certificate verification. */
enum CertificateStatus: string
{
    /** Draft awaiting issuance. */
    case Draft = 'draft';
    /** Stored requested state. */
    case REQUESTED = 'requested';
    /** Stored approved state. */
    case APPROVED = 'approved';
    /** Rejected certificate state eligible for a fresh draft. */
    case REJECTED = 'rejected';
    /** Issued certificate. */
    case ISSUED = 'issued';
    /** Previously issued certificate that has been revoked. */
    case REVOKED = 'revoked';

    /** Return the Indonesian display label for this certificate status. */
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

    /** Return the Bootstrap badge variant for this certificate status. */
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
