<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Subdivision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a subdivision project linked to its creator.
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /** Return the default attributes for a subdivision project linked to its creator. */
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

    /** Set the project status to ongoing. */
    public function ongoing(): static
    {
        return $this->state(/** Set the project status to ongoing. */ fn (array $attributes) => [
            'status' => ProjectStatus::ONGOING,
        ]);
    }

    /** Set the fixture status to completed. */
    public function completed(): static
    {
        return $this->state(/** Set the fixture status to completed. */ fn (array $attributes) => [
            'status' => ProjectStatus::COMPLETED,
        ]);
    }

    /** Set the project status to on hold. */
    public function onHold(): static
    {
        return $this->state(/** Set the project status to on hold. */ fn (array $attributes) => [
            'status' => ProjectStatus::ONHOLD,
        ]);
    }
}
