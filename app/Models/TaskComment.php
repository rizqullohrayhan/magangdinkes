<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\TaskCommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores a user's comment on a task.
 *
 * @property int $task_id
 * @property int $user_id
 */
class TaskComment extends Model
{
    /** @use HasFactory<TaskCommentFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'task_id',
        'user_id',
        'body',
    ];

    /** Retrieve the task associated with this task comment. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Retrieve the user associated with this task comment. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
