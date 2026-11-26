<?php

namespace Database\Factories;

use App\Models\Division;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Division>
 */
class DivisionFactory extends Factory
{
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

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
