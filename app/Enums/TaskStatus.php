<?php

namespace App\Enums;

enum TaskStatus:string
{
    case TODO = 'todo';
    case DOING = 'doing';
    case REVIEW = 'review';
    case DONE = 'done';
}
