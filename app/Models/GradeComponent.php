<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\GradeComponentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Defines weighted scoring components configured by SDMK and used by evaluations.
 *
 * @property string|null $desc_kurang
 * @property string|null $desc_cukup
 * @property string|null $desc_baik
 * @property string $weight
 * @property int $sort_order
 * @property bool $is_active
 */
class GradeComponent extends Model
{
    /** @use HasFactory<GradeComponentFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'weight',
        'desc_kurang', 'desc_cukup', 'desc_baik',
        'sort_order',
        'is_active',
    ];

    /** Define Eloquent casts for grade component attributes. */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Retrieve evaluation detail rows using this grade component. */
    public function evaluationDetails(): HasMany
    {
        return $this->hasMany(EvaluationDetail::class);
    }

    /** Keep records flagged is_active. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Sort grade_components by sort_order, then by id. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
