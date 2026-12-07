<?php

namespace Database\Factories;

use App\Models\GradeComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an active weighted evaluation component.
 *
 * @extends Factory<GradeComponent>
 */
class GradeComponentFactory extends Factory
{
    /** Return the default attributes for an active weighted evaluation component. */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'weight' => 20.00,
            'sort_order' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }

    /** Clear the fixture's is_active flag. */
    public function inactive(): static
    {
        return $this->state(/** Clear the fixture's is_active flag. */ fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
