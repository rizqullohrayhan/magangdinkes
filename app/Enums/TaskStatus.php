<?php

namespace App\Enums;

/** Defines tasks.status for intern and supervisor work tracking. */
enum TaskStatus: string
{
    /** Work has yet to start. */
    case TODO = 'todo';
    /** Work is in progress. */
    case DOING = 'doing';
    /** Work is awaiting review. */
    case REVIEW = 'review';
    /** Work is completed. */
    case DONE = 'done';

    /** Return the Indonesian display label for this task status. */
    public function label(): string
    {
        return match ($this) {
            self::TODO => 'Belum Dikerjakan',
            self::DOING => 'Sedang Dikerjakan',
            self::REVIEW => 'Menunggu Review',
            self::DONE => 'Selesai',
        };
    }

    /** Return the Bootstrap badge variant for this task status. */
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
