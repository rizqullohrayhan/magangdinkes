<?php

namespace App\Enums;

/** Defines final_report_products.type for intern deliverables. */
enum FinalReportProductType: string
{
    /** Uploaded file deliverable. */
    case FILE = 'file';
    /** External URL deliverable. */
    case LINK = 'link';

    /** Return the Indonesian display label for this final report product type. */
    public function label(): string
    {
        return match ($this) {
            self::FILE => 'Berkas',
            self::LINK => 'Tautan',
        };
    }
}
