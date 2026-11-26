<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Auditable;

    protected $fillable = [
        'name',
        'value',
        'description',
    ];

    public function scopeNamed(Builder $query, string $name): Builder
    {
        return $query->where('name', $name);
    }

    public static function getValue(string $name, mixed $default = null): mixed
    {
        return static::query()->where('name', $name)->value('value') ?? $default;
    }
}
