<?php

namespace Database\Factories;

use App\Models\RenstraItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RenstraItem>
 */
class RenstraItemFactory extends Factory
{
    /**
     * Define the model's default state.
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
