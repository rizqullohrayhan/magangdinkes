<?php

namespace App\Enums;

/** Defines acceptance_letters.status for SDMK drafting and release. */
enum LetterStatus: string
{
    /** Draft acceptance letter. */
    case DRAFT = 'draft';
    /** Issued acceptance letter. */
    case ISSUED = 'issued';

    /** Return the Indonesian display label for this letter status. */
    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ISSUED => 'Terbit',
        };
    }

    /** Return the Bootstrap badge variant for this letter status. */
    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::ISSUED => 'success',
        };
    }
}
