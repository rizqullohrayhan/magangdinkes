<?php

namespace App\Models;

use App\Enums\ActivityLogStatus;
use App\Traits\Auditable;
use Carbon\CarbonInterface;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'placement_id',
        'task_id',
        'date',
        'start_time',
        'end_time',
        'description',
        'status',
        'supervisor_note',
        'validated_by',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => ActivityLogStatus::class,
            'validated_at' => 'datetime',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function scopeForDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->whereDate('date', $dateString);
    }

    public function scopeStatus(Builder $query, ActivityLogStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePendingValidation(Builder $query): Builder
    {
        return $query->status(ActivityLogStatus::SUBMITTED);
    }
}
