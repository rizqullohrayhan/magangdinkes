<?php

namespace Database\Factories;

use App\Enums\ActivityLogStatus;
use App\Models\ActivityLog;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'placement_id' => Placement::factory(),
            'task_id' => null,
            'date' => now()->toDateString(),
            'start_time' => '08:30:00',
            'end_time' => '12:00:00',
            'description' => fake()->sentence(),
            'status' => ActivityLogStatus::SUBMITTED,
            'supervisor_note' => null,
            'validated_by' => null,
            'validated_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActivityLogStatus::DRAFT,
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActivityLogStatus::SUBMITTED,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActivityLogStatus::APPROVED,
            'supervisor_note' => 'Aktivitas sesuai target harian.',
            'validated_by' => User::factory()->supervisor(),
            'validated_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActivityLogStatus::REJECTED,
            'supervisor_note' => 'Mohon lengkapi detail output pekerjaan.',
            'validated_by' => User::factory()->supervisor(),
            'validated_at' => now(),
        ]);
    }
}
