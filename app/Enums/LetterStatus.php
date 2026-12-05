<?php

namespace App\Enums;

enum LetterStatus: string
{
    case DRAFT = 'draft';
    case ISSUED = 'issued';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ISSUED => 'Terbit',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::ISSUED => 'success',
        };
    }
}
