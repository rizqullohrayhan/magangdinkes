<?php

namespace App\Enums;

enum ProjectStatus:string
{
    case ONGOING = 'ongoing';
    case COMPLETED = 'completed';
    case ONHOLD = 'on_hold';

    public function label():string 
    {
        return match($this) {
            self::ONGOING => 'ongoing',
            self::COMPLETED => 'completed',
            self::ONHOLD => 'on_hold',
        };
    }
}
