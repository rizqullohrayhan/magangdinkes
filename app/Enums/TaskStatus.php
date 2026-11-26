<?php

namespace App\Enums;

enum TaskStatus: string
{
    case TODO = 'todo';
    case DOING = 'doing';
    case REVIEW = 'review';
    case DONE = 'done';

    public function label(): string
    {
        return match ($this) {
            self::TODO => 'Belum Dikerjakan',
            self::DOING => 'Sedang Dikerjakan',
            self::REVIEW => 'Menunggu Review',
            self::DONE => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::TODO => 'secondary',
            self::DOING => 'primary',
            self::REVIEW => 'warning',
            self::DONE => 'success',
        };
    }
}
