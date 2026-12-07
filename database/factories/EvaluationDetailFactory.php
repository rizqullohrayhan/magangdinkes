<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\GradeComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a component score and weight snapshot.
 *
 * @extends Factory<EvaluationDetail>
 */
class EvaluationDetailFactory extends Factory
{
    /** Return the default attributes for a component score and weight snapshot. */
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'grade_component_id' => GradeComponent::factory(),
            'score' => 88.00,
            'weight_snapshot' => 20.00,
        ];
    }
}
