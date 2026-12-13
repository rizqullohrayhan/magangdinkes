<?php

namespace App\Models;

use App\Models\Concerns\RestoresOnCreate;
use App\Traits\Auditable;
use Database\Factories\SubdivisionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Defines subdivisions within divisions for placement preferences, supervision, attendance locations and quotas.
 *
 * @property int $division_id
 * @property string $name
 * @property bool $is_active
 */
class Subdivision extends Model
{
    /** @use HasFactory<SubdivisionFactory> */
    use Auditable, HasFactory, RestoresOnCreate, SoftDeletes;

    /** @return list<non-empty-list<string>> Natural keys for archive recovery. */
    public static function uniqueKeys(): array
    {
        return [['code']];
    }

    /** @return array<string, mixed> Defaults restored for omitted fields. */
    public static function restoreDefaults(): array
    {
        return ['is_active' => true, 'alias' => null];
    }

    protected $fillable = [
        'code',
        'division_id',
        'name',
        'alias',
        'is_active',
    ];

    /** Define Eloquent casts for subdivision attributes. */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Retrieve the division associated with this subdivision. */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /** Retrieve the configured capacity for this subdivision. */
    public function quotas(): HasMany
    {
        return $this->hasMany(SubdivisionQuota::class);
    }

    /** Retrieve attendance locations associated with this subdivision. */
    public function attendanceLocations(): HasMany
    {
        return $this->hasMany(AttendanceLocation::class);
    }

    /** Retrieve supervisors associated with this subdivision. */
    public function supervisors(): HasMany
    {
        return $this->hasMany(Supervisor::class);
    }

    /** Retrieve applications that select this organizational unit as their preference. */
    public function preferredApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'preferred_subdivision_id');
    }

    /** Retrieve placements associated with this subdivision. */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /** Retrieve projects associated with this subdivision. */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** Keep records flagged is_active. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
