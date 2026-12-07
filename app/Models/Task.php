<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Traits\Auditable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stores project work assigned to a placement, including priority, due date and progress for interns and supervisors.
 *
 * @property int $project_id
 * @property int|null $assigned_to
 * @property \App\Enums\Priority $priority
 * @property \App\Enums\TaskStatus $status
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * Register the save hook that maintains completed_at for task reporting.
     *
     * Set it to the current time on transition to done or when a done task lacks
     * a timestamp. Clear it on a status change to any other state.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saving(/** Synchronize completed_at with transitions into and out of done. */ function (Task $task): void {
            if ($task->status === TaskStatus::DONE && ($task->isDirty('status') || $task->completed_at === null)) {
                $task->completed_at = now();
            } elseif ($task->isDirty('status') && $task->status !== TaskStatus::DONE) {
                $task->completed_at = null;
            }
        });
    }

    protected $fillable = [
        'project_id',
        'assigned_to',
        'title',
        'description',
        'priority',
        'status',
        'due_date',
        'progress',
        'completed_at',
    ];

    /** Define Eloquent casts for task attributes. */
    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => TaskStatus::class,
            'due_date' => 'date',
            'progress' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /** Retrieve the project associated with this task. */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Retrieve the placement referenced by assigned_to. */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Placement::class, 'assigned_to');
    }

    /** Retrieve task links in ascending id order. */
    public function links(): HasMany
    {
        return $this->hasMany(TaskLink::class)->orderBy('id');
    }

    /** Retrieve comments associated with this task. */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /** Retrieve activity logs associated with this task. */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, TaskStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Find unfinished tasks due by the relative cutoff, including overdue tasks.
     *
     * Rows without a due_date are excluded. The cutoff itself is inclusive.
     *
     * @param Builder $query Task query to constrain.
     * @param int $days Number of days to add to the current date, defaulting to seven.
     * @return Builder The constrained task query.
     */
    public function scopeDueSoon(Builder $query, int $days = 7): Builder
    {
        return $query->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays($days)->toDateString())
            ->where('status', '!=', TaskStatus::DONE);
    }
}
