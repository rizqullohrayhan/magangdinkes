<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\Institution;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intern>
 */
class InternFactory extends Factory
{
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

    public function unconsented(): static
    {
        return $this->state(fn (array $attributes) => [
            'consented_at' => null,
        ]);
    }
}
