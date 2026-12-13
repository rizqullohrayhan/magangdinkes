<?php

namespace App\Models;

use App\Enums\InstitutionType;
use App\Models\Concerns\RestoresOnCreate;
use App\Traits\Auditable;
use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Defines schools and universities associated with applications and interns.
 *
 * @property string $name
 * @property \App\Enums\InstitutionType $type
 */
class Institution extends Model
{
    /** @use HasFactory<InstitutionFactory> */
    use Auditable, HasFactory, RestoresOnCreate, SoftDeletes;

    /** @return list<non-empty-list<string>> Natural keys for archive recovery. */
    public static function uniqueKeys(): array
    {
        return [['name', 'type']];
    }

    /** @return array<string, mixed> Defaults restored for omitted fields. */
    public static function restoreDefaults(): array
    {
        return ['address' => null, 'contact' => null];
    }

    protected $fillable = [
        'name',
        'type',
        'address',
        'contact',
    ];

    /** Define Eloquent casts for institution attributes. */
    protected function casts(): array
    {
        return [
            'type' => InstitutionType::class,
        ];
    }

    /** Retrieve interns associated with this institution. */
    public function interns(): HasMany
    {
        return $this->hasMany(Intern::class);
    }

    /** Retrieve applications associated with this institution. */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** Filter institutions by the requested type. */
    public function scopeOfType(Builder $query, InstitutionType $type): Builder
    {
        return $query->where('type', $type);
    }
}
