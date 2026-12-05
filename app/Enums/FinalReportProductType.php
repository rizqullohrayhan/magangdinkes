<?php

namespace App\Enums;

enum FinalReportProductType: string
{
    case FILE = 'file';
    case LINK = 'link';

    public function label(): string
    {
        return match ($this) {
            self::FILE => 'Berkas',
            self::LINK => 'Tautan',
        };
    }
}
