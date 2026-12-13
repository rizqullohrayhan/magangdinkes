<?php

namespace App\Models;

use App\Models\Concerns\RestoresOnCreate;
use App\Traits\Auditable;
use Database\Factories\AttendanceLocationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Defines a subdivision attendance location and radius for placement assignment and attendance checks.
 *
 * @property int $subdivision_id
 * @property bool $is_active
 */
class AttendanceLocation extends Model
{
    /** @use HasFactory<AttendanceLocationFactory> */
    use Auditable, HasFactory, RestoresOnCreate, SoftDeletes;

    /** @return list<non-empty-list<string>> Natural keys for archive recovery. */
    public static function uniqueKeys(): array
    {
        return [['name']];
    }

    /** @return array<string, mixed> Defaults restored for omitted fields. */
    public static function restoreDefaults(): array
    {
        return ['is_active' => true, 'address' => null, 'subdivision_id' => null];
    }

    protected $fillable = [
        'subdivision_id',
        'name',
        'address',
        'latitude',
        'longitude',
        'radius_m',
        'is_active',
    ];

    /** Define Eloquent casts for attendance location attributes. */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'radius_m' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Retrieve the subdivision associated with this attendance location. */
    public function subdivision(): BelongsTo
    {
        return $this->belongsTo(Subdivision::class);
    }

    /** Retrieve placements associated with this attendance location. */
    public function placements(): HasMany
    {
        return $this->hasMany(Placement::class);
    }

    /** Keep records flagged is_active. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
