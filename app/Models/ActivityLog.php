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

/**
 * Records work performed on placements and tasks for intern submission and supervisor validation.
 *
 * @property int $placement_id
 * @property \App\Enums\ActivityLogStatus $status
 */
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

    /** Define Eloquent casts for activity log attributes. */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => ActivityLogStatus::class,
            'validated_at' => 'datetime',
        ];
    }

    /** Retrieve the placement associated with this activity log. */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }

    /** Retrieve the task associated with this activity log. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Retrieve the user referenced by validated_by. */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /** Match the calendar date, accepting a Carbon date or date string. */
    public function scopeForDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->whereDate('date', $dateString);
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, ActivityLogStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /** Keep submitted activity logs awaiting validation. */
    public function scopePendingValidation(Builder $query): Builder
    {
        return $query->status(ActivityLogStatus::SUBMITTED);
    }
}
