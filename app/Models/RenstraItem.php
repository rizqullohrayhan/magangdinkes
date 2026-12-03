<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\RenstraItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RenstraItem extends Model
{
    /** @use HasFactory<RenstraItemFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'code',
        'program_name',
        'indicator',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
