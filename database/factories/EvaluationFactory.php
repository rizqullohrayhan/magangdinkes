<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a placement evaluation with optional lock state.
 *
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    /** Return the default attributes for a placement evaluation with optional lock state. */
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'final_score' => 87.50,
            'evaluated_by' => User::factory()->supervisor(),
            'locked_at' => null,
            'locked_by' => null,
        ];
    }

    /** Set the evaluation lock fields. */
    public function locked(): static
    {
        return $this->state(/** Set the evaluation lock fields. */ fn (array $attributes) => [
            'locked_at' => now(),
            'locked_by' => User::factory()->supervisor(),
        ]);
    }
}
