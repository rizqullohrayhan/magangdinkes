<?php

namespace App\Models;

use App\Models\Concerns\RestoresOnCreate;
use App\Traits\Auditable;
use Database\Factories\DivisionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Defines divisions for SDMK master data and groups subdivisions and application preferences.
 *
 * @property string $name
 * @property bool $is_active
 */
class Division extends Model
{
    /** @use HasFactory<DivisionFactory> */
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
        'name',
        'alias',
        'is_active',
    ];

    /** Define Eloquent casts for division attributes. */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Retrieve subdivisions associated with this division. */
    public function subdivisions(): HasMany
    {
        return $this->hasMany(Subdivision::class);
    }

    /** Retrieve applications that select this organizational unit as their preference. */
    public function preferredApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'preferred_division_id');
    }

    /** Keep records flagged is_active. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
