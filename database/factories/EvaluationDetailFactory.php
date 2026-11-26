<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\GradeComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationDetail>
 */
class EvaluationDetailFactory extends Factory
{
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
