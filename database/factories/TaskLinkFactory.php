<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TaskLink> */
class TaskLinkFactory extends Factory
{
    public function definition(): array
    {
        return ['task_id' => Task::factory(), 'url' => 'https://example.test/tugas', 'label' => fake()->words(2, true), 'added_by' => User::factory()];
    }
}
