<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\Institution;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for an intern profile with a user and institution association.
 *
 * @extends Factory<Intern>
 */
class InternFactory extends Factory
{
    /** Return the default attributes for an intern profile with a user and institution association. */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->intern(),
            'institution_id' => Institution::factory(),
            'institution_name' => 'Universitas '.fake()->city(),
            'student_number' => fake()->numerify('2023########'),
            'major' => fake()->randomElement(['Kesehatan Masyarakat', 'Teknik Informatika', 'Sistem Informasi', 'Farmasi']),
            'education_level' => EducationLevel::BACHELOR,
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->address(),
            'consented_at' => now(),
        ];
    }

    /** Clear the intern profile's consent timestamp. */
    public function unconsented(): static
    {
        return $this->state(/** Clear the intern profile's consent timestamp. */ fn (array $attributes) => [
            'consented_at' => null,
        ]);
    }
}
