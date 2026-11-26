<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\SubdivisionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subdivision extends Model
{
    /** @use HasFactory<SubdivisionFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'division_id',
        'name',
        'alias',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(SubdivisionQuota::class);
    }

    public function attendanceLocations(): HasMany
    {
        return $this->hasMany(AttendanceLocation::class);
    }

    public function supervisors(): HasMany
    {
        return $this->hasMany(Supervisor::class);
    }

    public function preferredApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'preferred_subdivision_id');
    }

    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
