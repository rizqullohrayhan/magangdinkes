<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores named application settings managed by SDMK and consumed by SettingService.
 *
 * @property string $name
 * @property string|null $value
 */
class Setting extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'value',
        'description',
    ];

    /** Keep settings matching name. */
    public function scopeNamed(Builder $query, string $name): Builder
    {
        return $query->where('name', $name);
    }

    /**
     * Read value by settings.name directly from the database.
     *
     * @param string $name Setting name to look up.
     * @param mixed $default Fallback for a missing row or null value.
     * @return mixed The stored value or supplied fallback.
     */
    public static function getValue(string $name, mixed $default = null): mixed
    {
        return static::query()->where('name', $name)->value('value') ?? $default;
    }
}
