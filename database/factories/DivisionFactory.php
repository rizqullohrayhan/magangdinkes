<?php

namespace Database\Factories;

use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an active organizational division.
 *
 * @extends Factory<Division>
 */
class DivisionFactory extends Factory
{
    /** Return the default attributes for an active organizational division. */
    public function definition(): array
    {
        $word = fake()->unique()->lexify('DIV-????');

        return [
            'code' => strtolower($word),
            'name' => 'Bidang '.fake()->words(2, true),
            'alias' => strtoupper($word),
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
