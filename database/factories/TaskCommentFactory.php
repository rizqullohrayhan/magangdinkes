<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fixtures for a task comment and its author.
 *
 * @extends Factory<TaskComment>
 */
class TaskCommentFactory extends Factory
{
    /** Return the default attributes for a task comment and its author. */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
