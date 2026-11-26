<?php

namespace Database\Factories;

use App\Models\Division;
use App\Models\Subdivision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subdivision>
 */
class SubdivisionFactory extends Factory
{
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

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
