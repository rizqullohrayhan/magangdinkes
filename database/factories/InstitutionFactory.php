<?php

namespace Database\Factories;

use App\Enums\InstitutionType;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an institution with school and university variants.
 *
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /** Return the default attributes for an institution with school and university variants. */
    public function definition(): array
    {
        return [
            'name' => 'Universitas '.fake()->city(),
            'type' => InstitutionType::UNIVERSITY,
            'address' => fake()->address(),
            'contact' => fake()->numerify('031-#######'),
        ];
    }

    /** Set the institution type to school. */
    public function school(): static
    {
        return $this->state(/** Set the institution type to school. */ fn (array $attributes) => [
            'name' => 'SMK Negeri '.fake()->numberBetween(1, 15).' '.fake()->city(),
            'type' => InstitutionType::SCHOOL,
        ]);
    }

    /** Set the institution type to university. */
    public function university(): static
    {
        return $this->state(/** Set the institution type to university. */ fn (array $attributes) => [
            'type' => InstitutionType::UNIVERSITY,
        ]);
    }
}
