<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\SupervisorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Stores the Pembimbing profile linked to a user and subdivision and referenced by assigned placements.
 *
 * @property int $user_id
 * @property int $subdivision_id
 */
class Supervisor extends Model
{
    /** @use HasFactory<SupervisorFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'subdivision_id',
        'employee_number',
        'position',
        'phone',
    ];

    /** Retrieve the user associated with this supervisor. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Retrieve the subdivision associated with this supervisor. */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    /** Retrieve placements associated with this supervisor. */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /** Keep supervisors assigned to the given subdivision_id. */
    public function scopeInSubdivision(Builder $query, int $subdivisionId): Builder
    {
        return $query->where('subdivision_id', $subdivisionId);
    }
}
