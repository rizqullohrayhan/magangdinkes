<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Connects a project to a participating placement.
 *
 * @property int $project_id
 * @property int $placement_id
 */
class ProjectMember extends Model
{
    protected $fillable = [
        'project_id',
        'placement_id',
    ];

    /** Retrieve the project associated with this project member. */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Retrieve the placement associated with this project member. */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(Placement::class);
    }
}
