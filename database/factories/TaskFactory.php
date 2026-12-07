<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for project work with assignment, priority and progress attributes.
 *
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /** Return the default attributes for project work with assignment, priority and progress attributes. */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'assigned_to' => Placement::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => Priority::MEDIUM,
            'status' => TaskStatus::TODO,
            'due_date' => now()->addDays(7)->toDateString(),
            'progress' => 0,
            'completed_at' => null,
        ];
    }

    /** Set the task status to todo. */
    public function todo(): static
    {
        return $this->state(/** Set the task status to todo. */ fn (array $attributes) => [
            'status' => TaskStatus::TODO,
            'progress' => 0,
            'completed_at' => null,
        ]);
    }

    /** Set an in-progress task state. */
    public function doing(): static
    {
        return $this->state(/** Set an in-progress task state. */ fn (array $attributes) => [
            'status' => TaskStatus::DOING,
            'progress' => 50,
            'completed_at' => null,
        ]);
    }

    /** Set the task status to review. */
    public function review(): static
    {
        return $this->state(/** Set the task status to review. */ fn (array $attributes) => [
            'status' => TaskStatus::REVIEW,
            'progress' => 90,
            'completed_at' => null,
        ]);
    }

    /** Set a completed task state with completion metadata. */
    public function done(): static
    {
        return $this->state(/** Set a completed task state with completion metadata. */ fn (array $attributes) => [
            'status' => TaskStatus::DONE,
            'progress' => 100,
            'completed_at' => now(),
        ]);
    }

    /** Set high task priority. */
    public function highPriority(): static
    {
        return $this->state(/** Set high task priority. */ fn (array $attributes) => [
            'priority' => Priority::HIGH,
        ]);
    }
}
