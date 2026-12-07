<?php

namespace Database\Factories;

use App\Models\RenstraItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an active planning item available for project selection.
 *
 * @extends Factory<RenstraItem>
 */
class RenstraItemFactory extends Factory
{
    /**
     * Return the default attributes for an active planning item available for project selection.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('##########'),
            'program_name' => 'Program '.fake()->words(3, true),
            'indicator' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
