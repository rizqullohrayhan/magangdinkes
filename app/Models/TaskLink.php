<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores a link added to a task and identifies the author for authorization.
 *
 * @property int $task_id
 * @property int $added_by
 */
class TaskLink extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['task_id', 'url', 'label', 'added_by'];

    /** Retrieve the task associated with this task link. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Retrieve the user referenced by added_by. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
