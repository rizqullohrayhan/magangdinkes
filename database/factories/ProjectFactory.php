<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subdivision_id' => Subdivision::factory(),
            'created_by' => User::factory()->supervisor(),
            'name' => 'Proyek '.fake()->words(3, true),
            'description' => fake()->sentence(),
            'start_date' => now()->subDays(10)->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'status' => ProjectStatus::ONGOING,
        ];
    }

    public function ongoing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::ONGOING,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::COMPLETED,
        ]);
    }

    public function onHold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::ONHOLD,
        ]);
    }
}
