<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\EvaluationDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'weight_snapshot' => 'decimal:2',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function gradeComponent(): BelongsTo
    {
        return $this->belongsTo(GradeComponent::class);
    }
}
