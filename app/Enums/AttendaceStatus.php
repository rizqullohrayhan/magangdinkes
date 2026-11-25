<?php

namespace App\Enums;

enum AttendaceStatus:string
{
    case PRESENT = 'present';
    case LATE = 'late';
    case OUTSIDERADIUS = 'outside_radius';
    case PERMISSION = 'permission';
    case SICK = 'sick';
    case ABSENT = 'absent';

    
}
