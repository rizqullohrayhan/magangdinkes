<?php

namespace App\Enums;

enum ApplicationStatus:string
{
    case SUBMITTED = 'submitted';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match($this) {
            self::SUBMITTED => 'Submitted',
            self::ACCEPTED => 'Accepted',
            self::REJECTED => 'Rejected',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::SUBMITTED => 'primary',
            self::ACCEPTED => 'success',
            self::REJECTED => 'danger',
        };
    }
}
