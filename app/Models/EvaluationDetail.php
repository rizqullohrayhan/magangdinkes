<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\EvaluationDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores one grade_component score and its weighted value for an evaluation.
 *
 * @property int $evaluation_id
 * @property int $grade_component_id
 */
class EvaluationDetail extends Model
{
    /** @use HasFactory<EvaluationDetailFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'evaluation_id',
        'grade_component_id',
        'score',
        'weight_snapshot',
    ];

    /** Define Eloquent casts for evaluation detail attributes. */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'weight_snapshot' => 'decimal:2',
        ];
    }

    /** Retrieve the evaluation associated with this evaluation detail. */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /** Retrieve the grade component associated with this evaluation detail. */
    public function gradeComponent(): BelongsTo
    {
        return $this->belongsTo(GradeComponent::class);
    }
}
