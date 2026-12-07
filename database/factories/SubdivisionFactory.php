<?php

namespace Database\Factories;

use App\Models\Division;
use App\Models\Subdivision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an active subdivision linked to its division.
 *
 * @extends Factory<Subdivision>
 */
class SubdivisionFactory extends Factory
{
    /** Return the default attributes for an active subdivision linked to its division. */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('SUB????'));

        return [
            'code' => $code,
            'division_id' => Division::factory(),
            'name' => 'Sub-bidang '.fake()->words(2, true),
            'alias' => $code,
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
