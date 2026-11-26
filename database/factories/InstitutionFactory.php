<?php

namespace Database\Factories;

use App\Enums\InstitutionType;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Universitas '.fake()->city(),
            'type' => InstitutionType::UNIVERSITY,
            'address' => fake()->address(),
            'contact' => fake()->numerify('031-#######'),
        ];
    }

    public function school(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'SMK Negeri '.fake()->numberBetween(1, 15).' '.fake()->city(),
            'type' => InstitutionType::SCHOOL,
        ]);
    }

    public function university(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InstitutionType::UNIVERSITY,
        ]);
    }
}
