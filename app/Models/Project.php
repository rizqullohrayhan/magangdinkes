<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Traits\Auditable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Groups tasks and placement memberships for a subdivision project, optionally linked to a renstra_item.
 *
 * @property int|null $subdivision_id
 * @property int $created_by
 * @property \App\Enums\ProjectStatus $status
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'subdivision_id',
        'created_by',
        'renstra_item_id',
        'name',
        'tracking_url',
        'description',
        'start_date',
        'due_date',
        'status',
    ];

    /** Define Eloquent casts for project attributes. */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'status' => ProjectStatus::class,
        ];
    }

    /** Retrieve the subdivision associated with this project. */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    /** Retrieve the user referenced by created_by. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Retrieve the renstra item associated with this project. */
    public function renstraItem(): BelongsTo
    {
        return $this->belongsTo(RenstraItem::class);
    }

    /** Retrieve project members associated with this project. */
    public function projectMembers(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /** Retrieve participating placements through project_members. */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Placement::class, 'project_members')->withTimestamps();
    }

    /** Retrieve tasks associated with this project. */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Filter by the requested status. */
    public function scopeStatus(Builder $query, ProjectStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /** Keep projects in progress. */
    public function scopeOngoing(Builder $query): Builder
    {
        return $query->status(ProjectStatus::ONGOING);
    }
}
