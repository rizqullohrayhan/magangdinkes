<?php

namespace App\Models;

use App\Enums\InstitutionType;
use App\Traits\Auditable;
use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends Model
{
    /** @use HasFactory<InstitutionFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'address',
        'contact',
    ];

    protected function casts(): array
    {
        return [
            'type' => InstitutionType::class,
        ];
    }

    public function interns(): HasMany
    {
        return $this->hasMany(Intern::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopeOfType(Builder $query, InstitutionType $type): Builder
    {
        return $query->where('type', $type);
    }
}
