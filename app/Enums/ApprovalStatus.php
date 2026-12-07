<?php

namespace App\Enums;

/** Defines approval states used by attendance, attendance corrections and leave requests. */
enum ApprovalStatus: string
{
    /** Automatically classified without manual approval. */
    case AUTO = 'auto';
    /** Awaiting a processing decision. */
    case PENDING = 'pending';
    /** Approved by a reviewer. */
    case APPROVED = 'approved';
    /** Rejected by a reviewer. */
    case REJECTED = 'rejected';

    /** Return the Indonesian display label for this approval status. */
    public function label(): string
    {
        return match ($this) {
            self::AUTO => 'Otomatis',
            self::PENDING => 'Menunggu',
            self::APPROVED => 'Disetujui',
            self::REJECTED => 'Ditolak',
        };
    }

    /** Return the Bootstrap badge variant for this approval status. */
    public function color(): string
    {
        return match ($this) {
            self::AUTO => 'secondary',
            self::PENDING => 'warning',
            self::APPROVED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
