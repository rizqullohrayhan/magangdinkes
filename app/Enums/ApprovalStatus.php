<?php

namespace App\Enums;

enum ApprovalStatus:string
{
    case AUTO = 'auto';
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
}
